<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\AttendanceCorrection;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

class StudentObserver
{
    public function created(Student $student): void
    {
        $this->log('student_created', "Created student {$student->full_name} (LRN: {$student->lrn}).", $student);
    }

    public function updated(Student $student): void
    {
        $this->log('student_updated', "Updated student {$student->full_name}.", $student);
    }

    public function deleted(Student $student): void
    {
        $this->log('student_deleted', "Deleted student {$student->full_name} (LRN: {$student->lrn}).", $student);
    }

    /**
     * Deleting a student removes everything that belongs to them: gate
     * attendance, class attendance, correction requests (which reference the
     * attendance rows), guardian link requests, the guardian links, the audit
     * entries about the student, and the portal account. The admin confirmation
     * dialog warns about exactly this before the delete runs.
     */
    public function deleting(Student $student): void
    {
        AttendanceCorrection::where('student_id', $student->id)->delete();
        $student->attendanceRecords()->delete();
        $student->subjectAttendanceRecords()->delete();
        $student->linkRequests()->delete();
        $student->guardians()->detach();

        ActivityLog::where('subject_type', 'Student')
            ->where('subject_id', $student->id)
            ->delete();

        $user = $student->user;

        if ($user && $user->role === 'student') {
            $user->delete();
        }
    }

    private function log(string $action, string $description, Student $student): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'description' => $description,
            'subject_type' => 'Student',
            'subject_id' => $student->id,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
