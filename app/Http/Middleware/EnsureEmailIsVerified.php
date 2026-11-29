<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\OtpBypassService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    public function __construct(private readonly OtpBypassService $otpBypass) {}

    /**
     * Keep accounts that still need OTP verification inside the verification flow.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user
            && $user->email_verified_at === null
            && ! $this->otpBypass->isActiveFor($request, $user)
            && ! $request->routeIs('otp.*')
            && ! $request->routeIs('logout')
        ) {
            return redirect()->route('otp.show');
        }

        return $next($request);
    }
}
