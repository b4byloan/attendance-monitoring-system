<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsNotificationBell;
use App\Http\Requests\Account\UpdateAccountSettingsRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Notifications\EmailChangeCompletedNotification;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    use LoadsNotificationBell;

    public function edit(Request $request, OtpService $otp): View
    {
        $user = $request->user();
        $student = $user->isStudent() ? $user->student?->load(['section.adviser', 'guardians']) : null;
        $guardian = $user->isParent() ? ($user->guardian ?? $user->pendingGuardian) : null;
        $linkedStudents = $user->isParent() && $user->guardian
            ? $user->guardian->students()->with('section')->orderBy('students.last_name')->get()
            : collect();

        return view('account-settings.edit', [
            'user' => $user,
            'student' => $student,
            'guardian' => $guardian,
            'linkedGuardians' => $student?->guardians ?? collect(),
            'linkedStudents' => $linkedStudents,
            'firstName' => $this->currentNamePart($user, $student, $guardian, 'first_name'),
            'middleName' => $this->currentMiddleName($user, $student, $guardian),
            'lastName' => $this->currentNamePart($user, $student, $guardian, 'last_name'),
            'layout' => $this->layoutFor($user),
            'pendingEmailChange' => $otp->pendingEmailChange($user),
            'pendingEmailChangeRequest' => $user->pendingEmailChangeRequest,
        ])->with($this->notificationBellData());
    }

    public function update(UpdateAccountSettingsRequest $request, OtpService $otp): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            $nameParts = $this->resolveNameParts($user, $validated);

            $user->name = $this->composeName($nameParts) ?: ($validated['name'] ?? $user->name);

            if (! empty($validated['new_password'])) {
                $user->password = $validated['new_password'];
            }

            $user->save();
            $this->syncLinkedRecordName($user, $nameParts);
        });

        if (! $user->isAdmin()) {
            return back()->with('success', 'Your account has been updated.');
        }

        $newEmail = $validated['email'] ?? $user->email;

        if ($newEmail === $user->email) {
            return back()->with('success', 'Your account has been updated.');
        }

        $otp->sendEmailChangeCode($user, $newEmail);

        return back()->with('success', 'Your other changes were saved. We emailed a verification code to '.$newEmail.' — enter it below to finish changing your email.');
    }

    /**
     * Teachers can change their own profile picture from Account Settings.
     * The picture goes to the same public disk folder as the admin-side teacher
     * photo upload, and the previous file is deleted so replaced pictures do not
     * pile up. No other role has a profile picture upload here.
     */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isTeachingStaff(), 403, 'Only teacher accounts can change their profile picture here.');

        $validated = $request->validate([
            'photo' => ['required', 'image', 'max:5120'],
        ], [], [
            'photo' => 'profile picture',
        ]);

        if ($user->photo_path) {
            Storage::disk('public')->delete($user->photo_path);
        }

        $user->update([
            'photo_path' => $validated['photo']->store('teachers', 'public'),
        ]);

        return back()->with('success', 'Your profile picture has been updated.');
    }

    public function verifyEmail(Request $request, OtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'email_code' => ['required', 'digits:'.OtpService::CODE_LENGTH],
        ], [
            'email_code.digits' => 'Enter the '.OtpService::CODE_LENGTH.'-digit code we sent to the new email address.',
        ]);

        $email = $otp->verifyEmailChange($request->user(), $validated['email_code']);

        if (! $email) {
            return back()->withErrors([
                'email_code' => 'That code is invalid or has expired. Send a new code and try again.',
            ]);
        }

        $this->finalizeEmailChange($request->user(), $email);

        return back()->with('success', 'Your email address is now '.$email.'.');
    }

    public function resendEmail(Request $request, OtpService $otp): RedirectResponse
    {
        $pending = $otp->pendingEmailChange($request->user())
            ?? $request->user()->pendingEmailChangeRequest?->new_email;

        if (! $pending) {
            return back()->withErrors([
                'email_code' => 'There is no pending email change. Save a new email address first.',
            ]);
        }

        $otp->sendEmailChangeCode($request->user(), $pending);

        return back()->with('success', 'A new verification code was sent to '.$pending.'.');
    }

    public function cancelEmail(Request $request, OtpService $otp): RedirectResponse
    {
        $otp->cancelEmailChange($request->user());

        $request->user()->emailChangeRequests()
            ->where('status', 'pending')
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        return back()->with('info', 'Email change cancelled. Your current email address is unchanged.');
    }

    private function layoutFor(User $user): string
    {
        return $user->isAdmin() || $user->isTeachingStaff() ? 'layout' : 'simple-layout';
    }

    /**
     * The middle name the form starts with: the linked school record first,
     * then whatever can be read out of the account name.
     */
    private function currentMiddleName(User $user, ?Student $student, ?Guardian $guardian): ?string
    {
        $middleName = $student?->middle_name ?? $guardian?->middle_name;

        if (filled($middleName)) {
            return $middleName;
        }

        $parts = preg_split('/\s+/u', trim((string) $user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return count($parts) > 2 ? implode(' ', array_slice($parts, 1, -1)) : null;
    }

    /**
     * The first/last name the form starts with: the linked school record first,
     * then whatever can be read out of the account name.
     */
    private function currentNamePart(User $user, ?Student $student, ?Guardian $guardian, string $part): string
    {
        $value = $part === 'first_name'
            ? ($student?->first_name ?? $guardian?->first_name)
            : ($student?->last_name ?? $guardian?->last_name);

        if (filled($value)) {
            return (string) $value;
        }

        $parts = preg_split('/\s+/u', trim((string) $user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($part === 'first_name') {
            return $parts[0] ?? '';
        }

        return count($parts) > 1 ? (string) end($parts) : '';
    }

    /**
     * Uppercase a typed name part and collapse stray spacing, or null if blank.
     */
    private function normalizedPartName(?string $value): ?string
    {
        $value = Str::upper(preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '');

        return $value === '' ? null : $value;
    }

    /**
     * Build the first/middle/last (plus student suffix) parts from the submitted
     * fields. Students and guardians post separate name inputs, which win over
     * the single account name and are saved in uppercase; every other role still
     * edits the account name only.
     *
     * @param  array<string, mixed>  $validated
     * @return array{first: string, middle: ?string, last: string, suffix: ?string}
     */
    private function resolveNameParts(User $user, array $validated): array
    {
        $firstName = $this->normalizedPartName($validated['first_name'] ?? null);
        $lastName = $this->normalizedPartName($validated['last_name'] ?? null);

        if ($firstName !== null && $lastName !== null) {
            $student = $user->isStudent() ? $user->student : null;
            $guardian = $user->isParent() ? ($user->guardian ?? $user->pendingGuardian) : null;

            return [
                'first' => $firstName,
                'middle' => $this->normalizedMiddleName($validated['middle_name'] ?? null)
                    ?? $this->normalizedMiddleName($this->currentMiddleName($user, $student, $guardian)),
                'last' => $lastName,
                'suffix' => $student?->suffix,
            ];
        }

        return $this->nameParts(
            $user,
            (string) ($validated['name'] ?? $user->name),
            $this->normalizedMiddleName($validated['middle_name'] ?? null),
        );
    }

    /**
     * School records keep names in capitals, so the dedicated middle name
     * field is uppercased before it is stored on the student or guardian.
     */
    private function normalizedMiddleName(?string $middleName): ?string
    {
        $middleName = Str::upper(preg_replace('/\s+/u', ' ', trim((string) $middleName)) ?? '');

        return $middleName === '' ? null : $middleName;
    }

    /**
     * Split the typed account name into first/middle/last (plus the student
     * suffix) and let an explicitly entered middle name win. Keeping both
     * paths here is what keeps the account name and the school record in sync.
     *
     * @return array{first: string, middle: ?string, last: string, suffix: ?string}
     */
    private function nameParts(User $user, string $name, ?string $middleName = null): array
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $suffix = null;
        $student = $user->isStudent() ? $user->student : null;

        if ($student?->suffix && $parts && Str::upper((string) end($parts)) === Str::upper($student->suffix)) {
            $suffix = array_pop($parts);
        }

        $firstName = array_shift($parts) ?? trim($name);
        $lastName = $parts ? (string) array_pop($parts) : '';

        return [
            'first' => $firstName,
            'middle' => $middleName ?? ($parts ? implode(' ', $parts) : null),
            'last' => $lastName,
            'suffix' => $suffix,
        ];
    }

    /**
     * @param  array{first: string, middle: ?string, last: string, suffix: ?string}  $parts
     */
    private function composeName(array $parts): string
    {
        return collect([$parts['first'], $parts['middle'], $parts['last'], $parts['suffix']])
            ->map(fn (?string $part): string => trim((string) $part))
            ->filter()
            ->implode(' ');
    }

    /**
     * @param  array{first: string, middle: ?string, last: string, suffix: ?string}  $parts
     */
    private function syncLinkedRecordName(User $user, array $parts): void
    {
        if ($user->isParent()) {
            $guardian = $user->guardian ?? $user->pendingGuardian;

            $guardian?->update([
                'first_name' => $parts['first'],
                'middle_name' => $parts['middle'],
                'last_name' => $parts['last'],
            ]);

            return;
        }

        if (! $user->isStudent() || ! $user->student) {
            return;
        }

        $user->student->update([
            'first_name' => $parts['first'],
            'middle_name' => $parts['middle'],
            'last_name' => $parts['last'],
        ]);
    }

    /**
     * Close any open Gmail change request after the code was verified, mirror
     * the new address on the guardian record, and leave a notification so the
     * change is easy to trace.
     */
    private function finalizeEmailChange(User $user, string $email): void
    {
        $user->emailChangeRequests()
            ->where('status', 'pending')
            ->update(['status' => 'verified', 'verified_at' => now()]);

        $guardian = $user->guardian ?? $user->pendingGuardian;
        $guardian?->update(['email' => $email]);

        $user->notify(new EmailChangeCompletedNotification($email));
    }
}
