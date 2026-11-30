<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsNotificationBell;
use App\Http\Requests\Account\UpdateAccountSettingsRequest;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    use LoadsNotificationBell;

    public function edit(Request $request, OtpService $otp): View
    {
        $user = $request->user();

        return view('account-settings.edit', [
            'user' => $user,
            'student' => $user->isStudent() ? $user->student?->load('section.adviser') : null,
            'layout' => $this->layoutFor($user),
            'pendingEmailChange' => $otp->pendingEmailChange($user),
        ])->with($this->notificationBellData());
    }

    public function update(UpdateAccountSettingsRequest $request, OtpService $otp): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            $user->name = $validated['name'];

            if (! empty($validated['new_password'])) {
                $user->password = $validated['new_password'];
            }

            $user->save();
            $this->syncLinkedRecordName($user, $validated['name']);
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

        return back()->with('success', 'Your email address is now '.$email.'.');
    }

    public function resendEmail(Request $request, OtpService $otp): RedirectResponse
    {
        $pending = $otp->pendingEmailChange($request->user());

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

        return back()->with('info', 'Email change cancelled. Your current email address is unchanged.');
    }

    private function layoutFor(User $user): string
    {
        return $user->isAdmin() || $user->isTeachingStaff() ? 'layout' : 'simple-layout';
    }

    private function syncLinkedRecordName(User $user, string $name): void
    {
        $nameParts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($user->isParent()) {
            $guardian = $user->guardian ?? $user->pendingGuardian;

            if ($guardian) {
                $firstName = array_shift($nameParts) ?? $name;
                $lastName = (string) (array_pop($nameParts) ?? '');
                $middleName = $nameParts ? implode(' ', $nameParts) : null;

                $guardian->update([
                    'first_name' => $firstName,
                    'middle_name' => $middleName,
                    'last_name' => $lastName,
                ]);
            }

            return;
        }

        if (! $user->isStudent() || ! $user->student) {
            return;
        }

        $student = $user->student;

        if ($student->suffix && $nameParts && mb_strtoupper((string) end($nameParts), 'UTF-8') === mb_strtoupper($student->suffix, 'UTF-8')) {
            array_pop($nameParts);
        }

        $firstName = array_shift($nameParts) ?? $name;
        $lastName = (string) (array_pop($nameParts) ?? '');
        $middleName = $nameParts ? implode(' ', $nameParts) : null;

        $student->update([
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
        ]);
    }
}
