<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\OtpBypassService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly OtpBypassService $otpBypass
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            $requiresOtp = $user->email_verified_at === null
                && ! $this->otpBypass->isActiveFor($request, $user);

            return redirect()->route($requiresOtp ? 'otp.show' : $user->dashboardRoute());
        }

        return view('auth.login', ['schoolSettings' => Setting::current()]);
    }

    public function store(Request $request)
    {

        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $email = $this->resolveLoginEmail($credentials['email']);

        if (! $email || ! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'This account has been deactivated. Please contact the administrator.',
            ]);
        }

        if ($user->email_verified_at === null && $this->otpBypass->isEnabledFor($user)) {
            $this->otpBypass->activate($request, $user);
        } elseif ($user->email_verified_at === null) {
            if (! $this->otp->hasPendingCode($user)) {
                $this->otp->send($user);
            }

            $request->session()->regenerate();

            return redirect()->route('otp.show')
                ->with('status', 'Enter the verification code we emailed to '.$user->email.'.');
        }

        $user->update(['last_login_at' => now()]);
        $request->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute()));
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Turn the typed identifier into the account email address.
     *
     * Students may sign in with their 12-digit LRN and guardians with the
     * mobile number saved on their guardian record, while email keeps working
     * exactly as before. Resolving to the email lets the normal password check
     * keep handling hashing, "remember me", throttling and the inactive
     * account rule, so no security behaviour is bypassed.
     */
    private function resolveLoginEmail(string $identifier): ?string
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            return null;
        }

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return $identifier;
        }

        $digits = preg_replace('/\D+/', '', $identifier) ?? '';

        if ($digits === '') {
            return null;
        }

        // Student LRN: exactly 12 digits on the student record.
        if (strlen($digits) === 12) {
            $studentEmail = Student::query()
                ->where('lrn', $digits)
                ->whereHas('user', fn ($query) => $query->where('role', 'student'))
                ->with('user:id,email')
                ->first()
                ?->user
                ?->email;

            if ($studentEmail) {
                return $studentEmail;
            }
        }

        $phone = $this->normalizePhoneNumber($digits);

        return $phone === null ? null : $this->guardianEmailFor($phone);
    }

    /**
     * Guardian login by mobile number, accepting 09xxxxxxxxx, 9xxxxxxxxx,
     * +63 9xxxxxxxxx and formatted variants of the same number.
     */
    private function normalizePhoneNumber(string $digits): ?string
    {
        if (str_starts_with($digits, '63') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '0'.$digits;
        }

        return preg_match('/^09\d{9}$/', $digits) === 1 ? $digits : null;
    }

    private function guardianEmailFor(string $phone): ?string
    {
        $guardian = Guardian::query()
            ->whereNotNull('user_id')
            ->whereHas('user', fn ($query) => $query->where('role', 'parent'))
            ->where('phone_number', $phone)
            ->with('user:id,email')
            ->first();

        // Tolerate numbers saved before the forms normalised them, for example
        // "0917-123-4567" or "+63 917 123 4567".
        $guardian ??= Guardian::query()
            ->whereNotNull('user_id')
            ->whereHas('user', fn ($query) => $query->where('role', 'parent'))
            ->with('user:id,email')
            ->whereRaw(
                "REPLACE(REPLACE(REPLACE(REPLACE(phone_number, ' ', ''), '-', ''), '+', ''), '.', '') IN (?, ?)",
                [$phone, '63'.substr($phone, 1)],
            )
            ->first();

        return $guardian?->user?->email;
    }
}
