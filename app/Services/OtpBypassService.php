<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class OtpBypassService
{
    private const SESSION_KEY = 'otp_bypass_user_id';

    public function isEnabledFor(User $user): bool
    {
        $email = config('auth.otp_bypass.email');

        return config('app.env') === 'local'
            && (bool) config('auth.otp_bypass.enabled')
            && is_string($email)
            && trim($email) !== ''
            && strcasecmp(trim($email), $user->email) === 0;
    }

    public function isActiveFor(Request $request, User $user): bool
    {
        return $this->isEnabledFor($user)
            && $request->session()->get(self::SESSION_KEY) === $user->getKey();
    }

    public function activate(Request $request, User $user): void
    {
        $request->session()->put(self::SESSION_KEY, $user->getKey());
    }
}
