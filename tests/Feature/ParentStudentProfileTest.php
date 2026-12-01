<?php

use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAttendanceRecord;
use App\Models\User;

function parentProfileFixture(): array
{
    $adviser = User::factory()->create(['name' => 'Teacher Adviser', 'role' => 'teacher', 'is_active' => true]);
    $subjectTeacher = User::factory()->create(['name' => 'Teacher Subject', 'role' => 'teacher', 'is_active' => true]);

    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
        'adviser_id' => $adviser->id,
    ]);

    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);

    $student = Student::create([
        'lrn' => '123456789601',
        'first_name' => 'Profile',
        'middle_name' => 'P',
        'last_name' => 'Student',
        'section_id' => $section->id,
        'qr_code' => 'parent-profile-student-qr',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $guardianUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $guardian = Guardian::create([
        'first_name' => 'Guardian',
        'last_name' => 'Parent',
        'phone_number' => '09171234567',
        'email' => 'guardian.parent@example.test',
        'relationship_to_student' => 'Mother',
        'address' => 'Trece Martires City',
        'status' => 'active',
        'user_id' => $guardianUser->id,
    ]);
    $guardian->students()->attach($student->id);

    $subject = Subject::create([
        'name' => 'Science',
        'code' => 'SCI',
        'description' => 'Grade 10 science',
        'status' => 'active',
    ]);
    $subject->teachers()->attach($subjectTeacher);

    SubjectAttendanceRecord::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'recorded_by' => $subjectTeacher->id,
        'status' => 'present',
        'attendance_date' => now()->toDateString(),
        'scanned_at' => now(),
    ]);

    return [$guardianUser, $studentUser, $student, $section, $adviser, $subjectTeacher];
}

it('lets a linked guardian open the complete student profile', function () {
    [$guardianUser, , $student, $section, $adviser] = parentProfileFixture();

    $this->actingAs($guardianUser)
        ->get(route('parent.students.profile', $student))
        ->assertOk()
        ->assertSee('Student Profile')
        ->assertSee($student->lrn)
        ->assertSee($section->name)
        ->assertSee($section->school_year)
        ->assertSee($adviser->name)
        ->assertSee('Guardian Parent')
        ->assertSee('09171234567');
});

it('shows a view profile action for each linked student on the guardian dashboard', function () {
    [$guardianUser, , $student] = parentProfileFixture();

    $this->actingAs($guardianUser)
        ->get(route('parent.students.dashboard', $student))
        ->assertOk()
        ->assertSee('View Profile')
        ->assertSee(route('parent.students.profile', $student), false);
});

it('forbids guardians from viewing a student they are not linked to', function () {
    [, , $student] = parentProfileFixture();

    $strangerUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    Guardian::create([
        'first_name' => 'Stranger',
        'last_name' => 'Parent',
        'phone_number' => '09170000000',
        'status' => 'active',
        'user_id' => $strangerUser->id,
    ]);

    $this->actingAs($strangerUser)
        ->get(route('parent.students.profile', $student))
        ->assertForbidden();
});

it('lets a student view read-only information for a linked guardian', function () {
    [$guardianUser, $studentUser] = parentProfileFixture();
    $guardian = $guardianUser->guardian;
    $profileUrl = route('student.guardians.profile', $guardian);

    $this->actingAs($studentUser)
        ->get($profileUrl)
        ->assertOk()
        ->assertSee('Parent / Guardian Profile')
        ->assertSee($guardian->full_name)
        ->assertSee($guardian->relationship_to_student)
        ->assertSee($guardian->phone_number)
        ->assertSee($guardian->email)
        ->assertSee($guardian->address)
        ->assertDontSee('Edit Guardian')
        ->assertDontSee('Delete Guardian');

    $this->actingAs($studentUser)->patch($profileUrl)->assertMethodNotAllowed();
    $this->actingAs($studentUser)->delete($profileUrl)->assertMethodNotAllowed();
});

it('prevents students from viewing an unlinked guardian profile', function () {
    [, $studentUser] = parentProfileFixture();
    $unlinkedGuardian = Guardian::create([
        'first_name' => 'Unlinked',
        'last_name' => 'Guardian',
        'phone_number' => '09170000000',
        'status' => 'active',
    ]);

    $this->actingAs($studentUser)
        ->get(route('student.guardians.profile', $unlinkedGuardian))
        ->assertNotFound();
});

it('shows the assigned subject teacher in student and guardian attendance records', function () {
    [$guardianUser, $studentUser, $student, , , $subjectTeacher] = parentProfileFixture();

    $this->actingAs($studentUser)
        ->get(route('student.attendance'))
        ->assertOk()
        ->assertSee('Science')
        ->assertSee($subjectTeacher->name);

    $this->actingAs($guardianUser)
        ->get(route('parent.students.attendance', $student))
        ->assertOk()
        ->assertSee('Science')
        ->assertSee($subjectTeacher->name);
});
