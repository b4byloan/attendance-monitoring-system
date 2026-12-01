<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\OtpService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(private readonly OtpService $otp) {}

    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRoute());
        }

        $sections = Section::query()
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get(['id', 'name', 'grade_level']);

        return view('auth.register', [
            'schoolSettings' => Setting::current(),
            'sections' => $sections,
            'gradeLevels' => $sections->pluck('grade_level')
                ->filter(fn ($level) => in_array($level, Section::GRADE_LEVELS, true))
                ->unique()
                ->sort()
                ->values(),
            'activeTab' => old('registration_type') === 'student' ? 'student' : 'parent',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'phone_number' => preg_replace('/\D+/', '', (string) $request->input('phone_number')),
        ]);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $this->availableEmailRule()],
            'phone_number' => ['required', 'digits:11', 'regex:/^09\d{9}$/'],
            'relationship_to_student' => ['required', 'string', Rule::in(Guardian::RELATIONSHIPS)],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $name = collect([$validated['first_name'], $validated['middle_name'], $validated['last_name']])
            ->map(fn (string $part): string => trim($part))
            ->implode(' ');

        $user = DB::transaction(function () use ($validated, $name) {
            $this->purgeReclaimableRegistrations($validated['email']);

            $user = User::create([
                'name' => $name,
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'parent',
                'is_active' => true,
            ]);

            $guardian = Guardian::create([
                'first_name' => $validated['first_name'],
                'middle_name' => $validated['middle_name'],
                'last_name' => $validated['last_name'],
                'phone_number' => $validated['phone_number'],
                'email' => $validated['email'],
                'relationship_to_student' => $validated['relationship_to_student'],
                'status' => 'active',
            ]);

            $user->forceFill(['pending_guardian_id' => $guardian->id])->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $this->otp->send($user);

        return redirect()->route('otp.show')
            ->with('success', 'We emailed a verification code to '.$user->email.'. Enter it below to activate your account.');
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lrn' => ['required', 'digits:12'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'suffix' => ['nullable', 'string', 'in:Jr.,Sr.,II,III,IV,V'],
            'grade_level' => ['required', 'string', Rule::exists('sections', 'grade_level')],
            'section_id' => [
                'required',
                'integer',
                Rule::exists('sections', 'id')->where('grade_level', $request->input('grade_level')),
            ],
            'email' => ['required', 'string', 'email', 'max:255', $this->availableEmailRule()],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $student = Student::matchSchoolRecord(
            lrn: $validated['lrn'],
            firstName: $validated['first_name'],
            lastName: $validated['last_name'],
            sectionId: (int) $validated['section_id'],
            gradeLevel: $validated['grade_level'],
            middleName: $validated['middle_name'] ?? '',
            suffix: $validated['suffix'] ?? '',
            // Admins may save an initial while the student types the full
            // middle name (or the reverse); the first letter is the link.
            matchMiddleNameByFirstLetter: true,
        );

        if (! $student) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors([
                    'lrn' => 'The details you entered do not match any student record. Check your LRN, name including middle name and suffix, grade level, and section, or contact your school administrator.',
                ]);
        }

        $student->loadMissing('user');

        if ($student->user && ! $this->isReclaimableRegistration($student->user)) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors([
                    'lrn' => 'This student record already has a registered account. Please sign in instead.',
                ]);
        }

        $user = DB::transaction(function () use ($validated, $student): User {
            $this->purgeReclaimableRegistrations($validated['email'], $student);

            // Keep the format the student typed (initial or full middle name)
            // so the admin dashboard shows what they registered with.
            $this->syncRegisteredMiddleName($student, $validated['middle_name']);

            $user = User::create([
                'name' => $student->full_name,
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'student',
                'is_active' => true,
            ]);

            $user->forceFill(['pending_student_id' => $student->id])->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $this->otp->send($user);

        return redirect()->route('otp.show')
            ->with('success', 'We emailed a verification code to '.$user->email.'. Enter it below to activate your account.');
    }

    /**
     * Once the registration matched the admin-entered record (first letter of
     * the middle name), store the middle name in the format the student typed —
     * an initial or the full middle name — so the admin dashboard reflects
     * their input. Only the format is synced: when both sides already spell the
     * same middle name, the admin's stored value (and its casing) is kept.
     */
    private function syncRegisteredMiddleName(Student $student, string $middleName): void
    {
        $formatted = preg_replace('/[^\p{L}\p{N}\s\'\-]+/u', '', trim($middleName)) ?? '';
        $formatted = trim(preg_replace('/\s+/u', ' ', $formatted) ?? '');

        $normalize = fn (?string $value): string => mb_strtoupper(
            preg_replace('/[^\p{L}\p{N}]+/u', '', (string) $value) ?? '',
            'UTF-8',
        );

        if ($formatted === '' || $normalize($formatted) === $normalize($student->middle_name)) {
            return;
        }

        $student->update(['middle_name' => $formatted]);
    }

    /**
     * Reject addresses that belong to an active account, but let people reuse
     * an address whose earlier registration was never verified.
     */
    private function availableEmailRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $existing = User::where('email', $value)->first();

            if ($existing && ! $this->isReclaimableRegistration($existing)) {
                $fail('The email has already been taken.');
            }
        };
    }

    /**
     * An unverified parent/student registration can be replaced by a new
     * attempt; every other account keeps its email address reserved.
     */
    private function isReclaimableRegistration(User $user): bool
    {
        return $user->email_verified_at === null
            && in_array($user->role, ['parent', 'student'], true);
    }

    /**
     * Delete abandoned, unverified registrations so they cannot lock the
     * email address or the student record.
     */
    private function purgeReclaimableRegistrations(string $email, ?Student $student = null): void
    {
        $candidates = User::query()
            ->with('pendingGuardian')
            ->whereNull('email_verified_at')
            ->whereIn('role', ['parent', 'student'])
            ->where(function ($query) use ($email, $student) {
                $query->where('email', $email);

                if ($student) {
                    $query->orWhere('pending_student_id', $student->id);
                }

                if ($student?->user_id) {
                    $query->orWhereKey($student->user_id);
                }
            })
            ->get();

        foreach ($candidates as $candidate) {
            $candidate->pendingGuardian?->delete();
            $candidate->delete();
        }
    }
}
