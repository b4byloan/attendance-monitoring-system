<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsNotificationBell;
use App\Models\EmailChangeRequest;
use App\Models\User;
use App\Notifications\EmailChangeLinkNotification;
use App\Notifications\EmailChangeRequestedNotification;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gmail/email change flow for student and guardian portal accounts.
 *
 * The account owner states the Gmail they want, the administration is
 * notified, and a confirmation email with a button opens the form that asks
 * for the current Gmail, the new Gmail and the account password. Only after
 * the one-time password sent to the new address is verified does the login
 * Gmail actually change.
 */
class EmailChangeRequestController extends Controller
{
    use LoadsNotificationBell;

    public function create(Request $request): View
    {
        $user = $this->eligibleUser($request);

        return view('account-settings.request-email', [
            'user' => $user,
            'layout' => $this->layoutFor($user),
            'pendingRequest' => $user->pendingEmailChangeRequest,
        ])->with($this->notificationBellData());
    }

    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $this->eligibleUser($request);

        $validated = $request->validate([
            'new_email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [], [
            'new_email' => 'new Gmail address',
        ]);

        $newEmail = trim($validated['new_email']);

        if (strcasecmp($newEmail, $user->email) === 0) {
            throw ValidationException::withMessages([
                'new_email' => 'That is already the Gmail you sign in with. Enter a different address.',
            ]);
        }

        $emailChangeRequest = EmailChangeRequest::create([
            'user_id' => $user->id,
            'current_email' => $user->email,
            'new_email' => $newEmail,
            'token' => Str::random(64),
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        // Only the newest request may stay open, so an admin never has to
        // guess which Gmail the student or guardian actually wants.
        EmailChangeRequest::query()
            ->where('user_id', $user->id)
            ->whereKeyNot($emailChangeRequest->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        $otp->cancelEmailChange($user);

        $this->notifyAdmins($user, $emailChangeRequest);

        Notification::route('mail', $user->email)->notify(new EmailChangeLinkNotification(
            recipientName: $user->name,
            currentEmail: $user->email,
            newEmail: $newEmail,
            url: route('account-settings.email.change', $emailChangeRequest),
        ));

        return redirect()->route('account-settings.edit')->with(
            'success',
            'Gmail change request sent. Open the "Request for email changing" email we sent to '.$user->email.' to finish it.',
        );
    }

    public function edit(Request $request, EmailChangeRequest $emailChangeRequest, OtpService $otp): View|RedirectResponse
    {
        $user = $this->eligibleUser($request);
        $this->authorizeRequest($user, $emailChangeRequest);

        if (! $emailChangeRequest->isPending()) {
            return redirect()->route('account-settings.edit')
                ->with('info', 'That email change request is no longer active. Request a new Gmail change if you still need one.');
        }

        return view('account-settings.change-email', [
            'user' => $user,
            'layout' => $this->layoutFor($user),
            'emailChangeRequest' => $emailChangeRequest,
            'pendingEmailChange' => $otp->pendingEmailChange($user),
        ])->with($this->notificationBellData());
    }

    public function update(Request $request, EmailChangeRequest $emailChangeRequest, OtpService $otp): RedirectResponse
    {
        $user = $this->eligibleUser($request);
        $this->authorizeRequest($user, $emailChangeRequest);

        if (! $emailChangeRequest->isPending()) {
            return redirect()->route('account-settings.edit')
                ->with('info', 'That email change request is no longer active. Request a new Gmail change if you still need one.');
        }

        $validated = $request->validate([
            'current_email' => ['required', 'string', 'email', 'max:255'],
            'new_email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['required', 'string', 'current_password', 'confirmed'],
        ], [
            'password.current_password' => 'That password does not match the password on this account.',
            'password.confirmed' => 'The password confirmation does not match the password you typed.',
        ], [
            'password' => 'current password',
        ]);

        if (strcasecmp(trim($validated['current_email']), $user->email) !== 0) {
            throw ValidationException::withMessages([
                'current_email' => 'That is not the Gmail we have on file for this account.',
            ]);
        }

        $newEmail = trim($validated['new_email']);

        if (strcasecmp($newEmail, $user->email) === 0) {
            throw ValidationException::withMessages([
                'new_email' => 'The new Gmail must be different from your current Gmail.',
            ]);
        }

        $emailChangeRequest->update(['new_email' => $newEmail]);

        $otp->sendEmailChangeCode($user, $newEmail);

        return redirect()->route('account-settings.email.change', $emailChangeRequest)
            ->with(
                'success',
                'We emailed a '.OtpService::CODE_LENGTH.'-digit code to '.$newEmail.'. Enter it below to finish changing your Gmail.',
            );
    }

    /**
     * Only student and guardian accounts request a Gmail change this way;
     * administrators can edit their own address and staff accounts stay
     * read-only.
     */
    private function eligibleUser(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $user->isStudent() || $user->isParent(),
            403,
            'Only student and guardian accounts can request a Gmail change here.',
        );

        return $user;
    }

    private function authorizeRequest(User $user, EmailChangeRequest $emailChangeRequest): void
    {
        abort_unless($emailChangeRequest->user_id === $user->id, 403);
    }

    private function layoutFor(User $user): string
    {
        return $user->isAdmin() || $user->isTeachingStaff() ? 'layout' : 'simple-layout';
    }

    private function notifyAdmins(User $user, EmailChangeRequest $emailChangeRequest): void
    {
        $reviewUrl = route('admin.users.index', [
            'tab' => $user->isStudent() ? 'students' : 'guardians',
            'search' => $user->email,
        ]);

        User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->get()
            ->each(fn (User $admin) => $admin->notify(new EmailChangeRequestedNotification(
                requesterName: $user->name,
                requesterRole: $user->roleLabel(),
                currentEmail: $emailChangeRequest->current_email,
                newEmail: $emailChangeRequest->new_email,
                emailChangeRequestId: $emailChangeRequest->id,
                reviewUrl: $reviewUrl,
            )));
    }
}
