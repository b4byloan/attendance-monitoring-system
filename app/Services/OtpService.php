<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class OtpService
{
    public const CODE_LENGTH = 6;

    public const EXPIRES_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    /**
     * Create a fresh one-time password for the account and email it.
     */
    public function send(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'otp_code' => Hash::make($code),
            'otp_expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
            'otp_attempts' => 0,
        ])->save();

        $user->notify(new OtpCodeNotification($code, self::EXPIRES_MINUTES));
    }

    /**
     * Check the submitted code and mark the account as verified on success.
     */
    public function verify(User $user, string $code): bool
    {
        if (! $user->otp_code || ! $user->otp_expires_at || $user->otp_expires_at->isPast()) {
            return false;
        }

        if ($user->otp_attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $user->otp_code)) {
            $user->forceFill(['otp_attempts' => $user->otp_attempts + 1])->save();

            return false;
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
            'otp_attempts' => 0,
            'last_login_at' => now(),
        ])->save();

        $user->completePendingRegistration();

        return true;
    }

    /**
     * Whether a usable code is already waiting for this account.
     */
    public function hasPendingCode(User $user): bool
    {
        return $user->otp_code !== null
            && $user->otp_expires_at !== null
            && $user->otp_expires_at->isFuture()
            && $user->otp_attempts < self::MAX_ATTEMPTS;
    }

    /**
     * Email a verification code to a new address before an admin account
     * switches its login email to it.
     */
    public function sendEmailChangeCode(User $user, string $newEmail): void
    {
        $code = (string) random_int(100000, 999999);

        Cache::put($this->emailChangeKey($user), [
            'email' => $newEmail,
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES)->toIso8601String(),
            'attempts' => 0,
        ], now()->addMinutes(self::EXPIRES_MINUTES));

        Notification::route('mail', $newEmail)
            ->notify(new OtpCodeNotification($code, self::EXPIRES_MINUTES));
    }

    /**
     * The new email address currently waiting to be verified, if any.
     */
    public function pendingEmailChange(User $user): ?string
    {
        $change = $this->emailChangeData($user);

        return $change['email'] ?? null;
    }

    /**
     * Verify the code sent to the pending address and apply the change.
     */
    public function verifyEmailChange(User $user, string $code): ?string
    {
        $change = $this->emailChangeData($user);

        if (! $change) {
            return null;
        }

        if (! Hash::check($code, $change['code'])) {
            Cache::put($this->emailChangeKey($user), [
                ...$change,
                'attempts' => $change['attempts'] + 1,
            ], now()->addMinutes(self::EXPIRES_MINUTES));

            return null;
        }

        if (User::where('email', $change['email'])->whereKeyNot($user->id)->exists()) {
            Cache::forget($this->emailChangeKey($user));

            return null;
        }

        $user->forceFill([
            'email' => $change['email'],
            'email_verified_at' => now(),
        ])->save();

        Cache::forget($this->emailChangeKey($user));

        return $change['email'];
    }

    public function cancelEmailChange(User $user): void
    {
        Cache::forget($this->emailChangeKey($user));
    }

    /**
     * @return array{email: string, code: string, expires_at: string, attempts: int}|null
     */
    private function emailChangeData(User $user): ?array
    {
        $change = Cache::get($this->emailChangeKey($user));

        if (! is_array($change) || ! isset($change['email'], $change['code'], $change['expires_at'])) {
            return null;
        }

        if (Carbon::parse($change['expires_at'])->isPast() || ($change['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            Cache::forget($this->emailChangeKey($user));

            return null;
        }

        return [
            'email' => $change['email'],
            'code' => $change['code'],
            'expires_at' => $change['expires_at'],
            'attempts' => (int) ($change['attempts'] ?? 0),
        ];
    }

    private function emailChangeKey(User $user): string
    {
        return 'account-email-change:'.$user->id;
    }
}
