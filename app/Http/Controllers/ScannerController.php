<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsNotificationBell;
use App\Jobs\SendAttendanceSms;
use App\Models\AttendanceRecord;
use App\Models\Setting;
use App\Models\SmsNotification;
use App\Models\Student;
use App\Services\AttendanceNotifier;
use App\Services\AttendanceRules;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ScannerController extends Controller
{
    use LoadsNotificationBell;

    public function index()
    {
        return view('scanner.index')->with($this->notificationBellData());
    }

    public function verify(Request $request, AttendanceNotifier $notifier)
    {

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        $student = Student::findByQrCode($validated['token'])?->loadMissing('section');

        if (! $student) {
            return response()->json(['found' => false]);
        }

        $studentInfo = [
            'full_name' => $student->full_name,
            'lrn' => $student->lrn,
            'section' => $student->section?->name,
            'status' => $student->status,
            'photo_url' => $student->photo_path ? asset('storage/'.$student->photo_path) : null,
        ];
        if ($student->status !== 'active') {
            return response()->json([
                'found' => true,
                'active' => false,
                'student' => $studentInfo,
            ]);
        }

        if ($this->hasRecentScan($student->id)) {
            return response()->json([
                'found' => true,
                'active' => true,
                'attendance' => 'recent_duplicate',
                'student' => $studentInfo,
            ]);
        }

        $rules = AttendanceRules::make();
        $scannedAt = now();
        // Use the school timezone (not the raw app timezone) for the date so a
        // scan near midnight is filed on the school's calendar day.
        $today = $rules->localize($scannedAt)->toDateString();

        $hasCheckIn = AttendanceRecord::where('student_id', $student->id)
            ->where('type', 'check_in')
            ->whereDate('attendance_date', $today)
            ->exists();

        $hasCheckOut = AttendanceRecord::where('student_id', $student->id)
            ->where('type', 'check_out')
            ->whereDate('attendance_date', $today)
            ->exists();

        if ($hasCheckIn && $hasCheckOut) {
            return response()->json([
                'found' => true,
                'active' => true,
                'attendance' => 'already_completed',
                'student' => $studentInfo,
            ]);
        }

        $type = $hasCheckIn ? 'check_out' : 'check_in';
        $timing = $rules->evaluate($type, $scannedAt);

        try {
            $record = AttendanceRecord::create([
                'student_id' => $student->id,
                'type' => $type,
                'recorded_by' => $request->user()->id,
                'source' => 'online',
                'scanned_at' => $scannedAt,
                'attendance_date' => $today,
                ...$timing,
            ]);
        } catch (QueryException $e) {
            // Final safety net - the unique constraint on
            // (student_id, type, attendance_date) blocks a genuine
            // duplicate even if two scans land at nearly the same instant.
            return response()->json([
                'found' => true,
                'active' => true,
                'attendance' => 'error',
                'student' => $studentInfo,
            ]);
        }

        $this->dispatchAttendanceSms($record, $student);

        $notifier->notifyGuardians($student, [
            'date' => $record->attendance_date->format('F j, Y'),
            'time' => $record->scanned_at->format('h:i A'),
            'subject' => null,
            'status' => $type === 'check_in' ? 'TIME IN' : 'TIME OUT',
            'recorded_by' => $request->user()->name,
        ]);

        return response()->json([
            'found' => true,
            'active' => true,
            'attendance' => $type,
            'time' => $record->scanned_at->format('h:i A'),
            'is_late' => $record->is_late,
            'late_minutes' => $record->late_minutes,
            'early_out' => $record->early_out,
            'after_cutoff' => $record->after_cutoff,
            'timing' => $record->timingLabel(),
            'late_count' => $student->fresh()->late_count,
            'late_flagged' => $student->fresh()->isLateFlaggedAgainst($rules->lateFlagThreshold()),
            'student' => $studentInfo,
        ]);

    }

    public function directory()
    {
        $students = Student::with('section')->get()->map(fn ($s) => [
            'qr_code' => $s->qr_code,
            'full_name' => $s->full_name,
            'section' => $s->section?->name,
            'status' => $s->status,
        ]);

        return response()->json($students);
    }

    private function hasRecentScan(int $studentId): bool
    {
        return AttendanceRecord::where('student_id', $studentId)
            ->where('scanned_at', '>=', now()->subMinutes(2))
            ->exists();
    }

    public function sync(Request $request, AttendanceNotifier $notifier)
    {
        $validated = $request->validate([
            'qr_code' => ['required', 'string'],
            'scanned_at' => ['required', 'date'],
            'attendance_date' => ['required', 'date'],
        ]);

        $student = Student::findByQrCode($validated['qr_code']);

        if (! $student) {
            return response()->json(['status' => 'error', 'message' => 'Student not found.']);
        }

        if ($student->status !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Student is not active.']);
        }

        if ($this->hasRecentScan($student->id)) {
            return response()->json(['status' => 'duplicate']);
        }

        $hasCheckIn = AttendanceRecord::where('student_id', $student->id)
            ->where('type', 'check_in')
            ->whereDate('attendance_date', $validated['attendance_date'])
            ->exists();

        $hasCheckOut = AttendanceRecord::where('student_id', $student->id)
            ->where('type', 'check_out')
            ->whereDate('attendance_date', $validated['attendance_date'])
            ->exists();

        if ($hasCheckIn && $hasCheckOut) {
            return response()->json(['status' => 'duplicate']);
        }

        $type = $hasCheckIn ? 'check_out' : 'check_in';
        $rules = AttendanceRules::make();
        $scannedAt = Carbon::parse($validated['scanned_at']);
        $timing = $rules->evaluate($type, $scannedAt);

        try {
            $record = AttendanceRecord::create([
                'student_id' => $student->id,
                'type' => $type,
                'recorded_by' => $request->user()->id,
                'source' => 'offline_sync',
                'scanned_at' => $scannedAt,
                'attendance_date' => $validated['attendance_date'],
                ...$timing,
                'synced_at' => now(),
            ]);
        } catch (QueryException $e) {
            // The unique constraint caught a race we missed above -
            // e.g. two devices syncing the same student seconds apart.
            return response()->json(['status' => 'duplicate']);
        }

        $this->dispatchAttendanceSms($record, $student);

        $notifier->notifyGuardians($student, [
            'date' => $record->attendance_date->format('F j, Y'),
            'time' => $record->scanned_at->format('h:i A'),
            'subject' => null,
            'status' => $type === 'check_in' ? 'TIME IN' : 'TIME OUT',
            'recorded_by' => $request->user()->name,
        ]);

        return response()->json(['status' => 'synced', 'type' => $type]);
    }

    private function dispatchAttendanceSms($record, Student $student): void
    {
        if (! Setting::current()->sms_enabled) {
            $record->update(['sms_status' => 'not_applicable']);

            return;
        }
        $guardians = $student->guardians->where('status', 'active');

        if ($guardians->isEmpty()) {
            $record->update(['sms_status' => 'not_applicable']);

            return;
        }

        $actionText = $record->type === 'check_in' ? 'checked in' : 'checked out';
        $message = "{$student->full_name} {$actionText} at {$record->scanned_at->format('h:i A, F j, Y')}.";

        foreach ($guardians as $guardian) {
            $notification = SmsNotification::create([
                'attendance_record_id' => $record->id,
                'guardian_id' => $guardian->id,
                'phone_number' => $guardian->phone_number,
                'message' => $message,
                'status' => 'pending',
            ]);

            SendAttendanceSms::dispatch($notification);
        }
    }
}
