<?php

use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Guardian;
use App\Models\GuardianLinkRequest;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAttendanceRecord;
use App\Models\User;

function studentDeletionFixture(): array
{
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $section = Section::create([
        'name' => 'Grade 8 - Luna',
        'grade_level' => 'Grade 8',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);

    $student = Student::create([
        'lrn' => '123456789921',
        'first_name' => 'DELETE',
        'middle_name' => 'D',
        'last_name' => 'STUDENT',
        'section_id' => $section->id,
        'qr_code' => 'student-deletion-qr',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $guardianUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $guardian = Guardian::create([
        'first_name' => 'DELETE',
        'middle_name' => 'D',
        'last_name' => 'GUARDIAN',
        'phone_number' => '09171234001',
        'status' => 'active',
        'user_id' => $guardianUser->id,
    ]);
    $guardian->students()->attach($student->id);

    $teacher = User::factory()->create(['name' => 'Teacher Record Keeper', 'role' => 'teacher', 'is_active' => true]);

    $subject = Subject::create([
        'name' => 'Chemistry',
        'code' => 'CHEM',
        'description' => 'Grade 8 chemistry',
        'status' => 'active',
    ]);
    $subject->teachers()->attach($teacher);

    return [$admin, $student, $studentUser, $guardian, $teacher, $subject];
}

it('permanently deletes a student together with their account and related history', function () {
    [$admin, $student, $studentUser, $guardian, $teacher, $subject] = studentDeletionFixture();

    $attendance = AttendanceRecord::create([
        'student_id' => $student->id,
        'type' => 'check_in',
        'attendance_date' => now()->toDateString(),
        'scanned_at' => now(),
        'recorded_by' => $teacher->id,
    ]);

    SubjectAttendanceRecord::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'recorded_by' => $teacher->id,
        'status' => 'present',
        'attendance_date' => now()->toDateString(),
        'scanned_at' => now(),
    ]);

    $correction = AttendanceCorrection::create([
        'attendance_record_id' => $attendance->id,
        'student_id' => $student->id,
        'reason' => 'Wrong time',
        'requested_by' => $studentUser->id,
    ]);

    $linkRequest = GuardianLinkRequest::create([
        'guardian_id' => $guardian->id,
        'student_id' => $student->id,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.students.destroy', $student))
        ->assertRedirect(route('admin.students.index'))
        ->assertSessionHas('success');

    $this->assertModelMissing($student);
    $this->assertModelMissing($studentUser);
    $this->assertModelMissing($correction);
    $this->assertModelMissing($linkRequest);
    $this->assertDatabaseCount('attendance_records', 0);
    $this->assertDatabaseCount('subject_attendance_records', 0);
    $this->assertDatabaseCount('attendance_corrections', 0);
    $this->assertDatabaseMissing('guardian_student', ['student_id' => $student->id]);
});

it('bulk deletes the selected students together with their attendance history', function () {
    [$admin, $student] = studentDeletionFixture();

    $other = Student::create([
        'lrn' => '123456789922',
        'first_name' => 'BULK',
        'middle_name' => 'B',
        'last_name' => 'DELETE',
        'section_id' => $student->section_id,
        'qr_code' => 'student-bulk-delete-qr',
        'status' => 'active',
    ]);

    AttendanceRecord::create([
        'student_id' => $student->id,
        'type' => 'check_in',
        'attendance_date' => now()->toDateString(),
        'scanned_at' => now(),
    ]);

    AttendanceRecord::create([
        'student_id' => $other->id,
        'type' => 'check_in',
        'attendance_date' => now()->toDateString(),
        'scanned_at' => now(),
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.students.bulk-destroy'), ['ids' => [$student->id, $other->id]])
        ->assertRedirect(route('admin.students.index'))
        ->assertSessionHas('success');

    $this->assertModelMissing($student);
    $this->assertModelMissing($other);
    $this->assertDatabaseCount('attendance_records', 0);
});

it('removes the student deactivate and activate actions', function () {
    [$admin, $student] = studentDeletionFixture();

    expect(Route::has('admin.students.toggle-status'))->toBeFalse();

    $this->actingAs($admin)
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertDontSee('Deactivate')
        ->assertDontSee('student-status-modal')
        ->assertSee('Delete');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'students']))
        ->assertOk()
        ->assertDontSee('Deactivate')
        ->assertDontSee('student-status-modal');

    // The edit form no longer offers a status change either.
    $this->actingAs($admin)
        ->get(route('admin.students.show', $student))
        ->assertOk()
        ->assertDontSee('name="status"', false);
});

it('warns that deleting a student erases their attendance records and related history', function () {
    [$admin] = studentDeletionFixture();

    $warning = 'permanently removes their portal account, QR and track records, gate and class attendance records, correction requests, guardian links, and all related history';

    $this->actingAs($admin)
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertSee($warning, false)
        ->assertSee('Every checked student is deleted permanently', false);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'students']))
        ->assertOk()
        ->assertSee($warning, false);
});

it('no longer blocks scanning or record matching by student status', function () {
    [$admin, $student] = studentDeletionFixture();

    $student->update(['status' => 'inactive']);

    $this->actingAs($admin)
        ->postJson(route('scanner.verify'), ['token' => $student->qr_code])
        ->assertOk()
        ->assertJson(['found' => true, 'active' => true]);

    $matched = Student::matchSchoolRecord(
        lrn: $student->lrn,
        firstName: 'DELETE',
        lastName: 'STUDENT',
        sectionId: (int) $student->section_id,
        gradeLevel: 'Grade 8',
        middleName: 'D',
    );

    expect($matched?->id)->toBe($student->id);
});

it('bulk deletes students from the users table with their attendance history', function () {
    [$admin, $student, $studentUser] = studentDeletionFixture();

    AttendanceRecord::create([
        'student_id' => $student->id,
        'type' => 'check_in',
        'attendance_date' => now()->toDateString(),
        'scanned_at' => now(),
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.users.bulk-destroy'), [
            'tab' => 'students',
            'ids' => [$student->id],
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'students']))
        ->assertSessionHas('success');

    $this->assertModelMissing($student);
    $this->assertModelMissing($studentUser);
    $this->assertDatabaseCount('attendance_records', 0);
});
