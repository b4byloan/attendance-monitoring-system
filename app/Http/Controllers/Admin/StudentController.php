<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\LoadsNotificationBell;
use App\Http\Controllers\Concerns\RedirectsAfterForm;
use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    use LoadsNotificationBell;
    use RedirectsAfterForm;

    public function index(Request $request)
    {
        $sort = (string) $request->input('sort');
        $direction = strtolower((string) $request->input('direction')) === 'desc' ? 'desc' : 'asc';

        $query = Student::with('section', 'user')
            ->withCount(['attendanceRecords as late_count' => fn ($q) => $q->where('is_late', true)]);

        if ($search = $request->input('search')) {
            $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            $query->where(function ($q) use ($terms) {
                foreach ($terms as $term) {
                    $q->where(function ($q) use ($term) {
                        if (ctype_digit($term)) {
                            $q->orWhere('students.id', $term);
                        }

                        $q->orWhere('students.lrn', 'like', "%{$term}%")
                            ->orWhere('students.first_name', 'like', "%{$term}%")
                            ->orWhere('students.middle_name', 'like', "%{$term}%")
                            ->orWhere('students.last_name', 'like', "%{$term}%")
                            ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$term}%"));
                    });
                }
            });
        }

        $this->applySorting($query, $sort, $direction);

        $students = $query->paginate(10)->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'lateThreshold' => Setting::current()->lateFlagThreshold(),
            'sections' => Section::orderBy('name')->get(['id', 'name']),
        ])->with($this->notificationBellData());
    }

    private function applySorting(Builder $query, string $sort, string $direction): void
    {
        $sortable = [
            'lrn' => 'students.lrn',
            'name' => 'students.last_name',
            'section' => 'sections.name',
            'email' => 'users.email',
            'status' => 'students.status',
        ];

        if (! array_key_exists($sort, $sortable)) {
            $query->orderBy('students.last_name')->orderBy('students.first_name');

            return;
        }

        if ($sort === 'section') {
            $query->leftJoin('sections', 'sections.id', '=', 'students.section_id')->select('students.*');
        }

        if ($sort === 'email') {
            $query->leftJoin('users', 'users.id', '=', 'students.user_id')->select('students.*');
        }

        $query->orderBy($sortable[$sort], $direction);

        if ($sort === 'name') {
            $query->orderBy('students.first_name', $direction);
        }
    }

    public function create()
    {
        $sections = Section::orderBy('name')->get();

        return view('admin.students.create', compact('sections'))->with($this->notificationBellData());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'lrn' => ['required', 'digits:12', 'unique:students,lrn'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'suffix' => ['nullable', Rule::in(Student::SUFFIXES)],
            'section_id' => ['required', 'exists:sections,id'],
        ]);

        // Every student gets one permanent QR token. It is never regenerated,
        // so printed QR codes remain valid for the student's whole stay.
        $validated['qr_code'] = Str::random(32);
        $validated['status'] = 'active';

        Student::create($validated);

        return $this->redirectAfterForm($request, route('admin.students.index'))
            ->with('success', 'Student added.');
    }

    public function show(Request $request, Student $student)
    {
        $student->load('section.adviser', 'guardians', 'user');

        $subjects = Subject::query()->where('status', 'active')->orderBy('name')->get();
        $selectedSubjectId = $request->integer('subject') ?: null;

        if ($selectedSubjectId && ! $subjects->contains('id', $selectedSubjectId)) {
            $selectedSubjectId = null;
        }

        $gateRecords = $student->attendanceRecords()
            ->with('recordedBy')
            ->orderByDesc('attendance_date')
            ->orderByDesc('scanned_at')
            ->paginate(10, ['*'], 'gate_page')
            ->withQueryString();

        $subjectRecords = $student->subjectAttendanceRecords()
            ->with('subject', 'recordedBy')
            ->when($selectedSubjectId, fn ($query) => $query->where('subject_id', $selectedSubjectId))
            ->orderByDesc('attendance_date')
            ->orderByDesc('scanned_at')
            ->paginate(10, ['*'], 'subject_page')
            ->withQueryString();

        return view('admin.students.show', [
            'student' => $student,
            'lateThreshold' => Setting::current()->lateFlagThreshold(),
            'subjects' => $subjects,
            'sections' => Section::orderBy('name')->get(['id', 'name']),
            'selectedSubjectId' => $selectedSubjectId,
            'gateRecords' => $gateRecords,
            'subjectRecords' => $subjectRecords,
            'attendanceCount' => $student->attendanceRecords()->count(),
            'activeTab' => $request->input('tab', 'information'),
        ])->with($this->notificationBellData());
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'lrn' => ['required', 'digits:12', 'unique:students,lrn,'.$student->id],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'suffix' => ['nullable', Rule::in(Student::SUFFIXES)],
            'section_id' => ['required', 'exists:sections,id'],
        ]);

        $student->update($validated);

        return redirect()->route('admin.students.show', $student)->with('success', 'Student updated.');
    }

    public function destroy(Request $request, Student $student)
    {
        // The StudentObserver removes the attendance records, correction
        // requests, guardian links and portal account together with the student,
        // so the warning on the delete dialog is exactly what happens here.
        DB::transaction(fn () => $student->delete());

        // Deletes triggered from the Users screen carry a redirect_to value so
        // the admin stays on that tab instead of jumping to Manage Students.
        return $this->redirectAfterForm($request, route('admin.students.index'))
            ->with('success', 'Student deleted permanently along with their account, attendance records, and related history.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = 0;

        DB::transaction(function () use ($validated, &$deleted): void {
            foreach (Student::whereIn('id', $validated['ids'])->get() as $student) {
                $student->delete();
                $deleted++;
            }
        });

        $redirect = $this->redirectAfterForm($request, route('admin.students.index'));

        if ($deleted === 0) {
            return $redirect->with('error', 'No matching student records were selected.');
        }

        return $redirect->with(
            'success',
            $deleted.' student record(s) deleted permanently along with their accounts, attendance records, and related history.',
        );
    }

    public function resetPassword(Student $student)
    {
        $user = $student->user;

        if (! $user || ! $user->email) {
            return back()->withErrors(['password' => 'This student has not registered a portal account yet.']);
        }

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Password reset email sent to '.$user->email.'.');
        }

        return back()->withErrors(['password' => __($status)]);
    }
}
