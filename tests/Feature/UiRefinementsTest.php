<?php

use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAttendanceRecord;
use App\Models\User;

function uiRefinementSection(): Section
{
    return Section::create([
        'name' => 'Grade 9 - Mabini',
        'grade_level' => 'Grade 9',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);
}

it('links the grade level and section in the users students table to the section page', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $section = uiRefinementSection();

    Student::create([
        'lrn' => '123456789911',
        'first_name' => 'LINKED',
        'middle_name' => 'L',
        'last_name' => 'STUDENT',
        'section_id' => $section->id,
        'qr_code' => 'ui-refinement-linked-student',
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'students']))
        ->assertOk()
        ->assertSee(route('admin.sections.show', $section), false)
        ->assertSee('Grade 9')
        ->assertSee($section->name);
});

it('links the section column on the students page to the section page', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $section = uiRefinementSection();

    Student::create([
        'lrn' => '123456789912',
        'first_name' => 'LINKED',
        'middle_name' => 'L',
        'last_name' => 'STUDENT',
        'section_id' => $section->id,
        'qr_code' => 'ui-refinement-linked-student-page',
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertSee(route('admin.sections.show', $section), false)
        ->assertSee($section->name);
});

it('shows subject teacher names as badges in the student and guardian attendance tables', function () {
    $adviser = User::factory()->create(['name' => 'Teacher Badge Adviser', 'role' => 'teacher', 'is_active' => true]);
    $subjectTeacher = User::factory()->create(['name' => 'Teacher Badge Subject', 'role' => 'teacher', 'is_active' => true]);

    $section = uiRefinementSection();
    $section->update(['adviser_id' => $adviser->id]);

    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);
    $student = Student::create([
        'lrn' => '123456789913',
        'first_name' => 'BADGE',
        'middle_name' => 'B',
        'last_name' => 'STUDENT',
        'section_id' => $section->id,
        'qr_code' => 'ui-refinement-badge-student',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $guardianUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $guardian = Guardian::create([
        'first_name' => 'BADGE',
        'middle_name' => 'B',
        'last_name' => 'GUARDIAN',
        'phone_number' => '09171234599',
        'status' => 'active',
        'user_id' => $guardianUser->id,
    ]);
    $guardian->students()->attach($student->id);

    $subject = Subject::create([
        'name' => 'Physics',
        'code' => 'PHY',
        'description' => 'Grade 9 physics',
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

    $this->actingAs($studentUser)
        ->get(route('student.attendance'))
        ->assertOk()
        ->assertSee('Physics')
        ->assertSee($subjectTeacher->name)
        ->assertSee('bg-indigo-100', false)
        ->assertSee('text-indigo-800', false);

    $this->actingAs($guardianUser)
        ->get(route('parent.students.attendance', $student))
        ->assertOk()
        ->assertSee('Physics')
        ->assertSee($subjectTeacher->name)
        ->assertSee('bg-indigo-100', false);
});

it('marks page level save forms for the transition overlay', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.students.create'))
        ->assertOk()
        ->assertSee('data-page-transition', false);

    $this->actingAs($admin)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('data-page-transition', false);
});

it('lists the linked students as clickable badges in the users guardians table', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $section = uiRefinementSection();

    $guardian = Guardian::create([
        'first_name' => 'CHIP',
        'middle_name' => 'C',
        'last_name' => 'GUARDIAN',
        'phone_number' => '09171234011',
        'status' => 'active',
    ]);

    $first = Student::create([
        'lrn' => '123456789941',
        'first_name' => 'FIRST',
        'middle_name' => 'F',
        'last_name' => 'CHILD',
        'section_id' => $section->id,
        'qr_code' => 'guardian-chip-first',
        'status' => 'active',
    ]);

    $second = Student::create([
        'lrn' => '123456789942',
        'first_name' => 'SECOND',
        'middle_name' => 'S',
        'last_name' => 'CHILD',
        'section_id' => $section->id,
        'qr_code' => 'guardian-chip-second',
        'status' => 'active',
    ]);

    $guardian->students()->attach([$first->id, $second->id]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'guardians']))
        ->assertOk()
        ->assertSee($guardian->full_name)
        ->assertSee($first->full_name)
        ->assertSee($second->full_name)
        ->assertSee(route('admin.students.show', $first), false)
        ->assertSee(route('admin.students.show', $second), false)
        ->assertSee('bg-indigo-100', false)
        ->assertSee('text-indigo-800', false)
        ->assertSee('View/Edit '.$first->full_name, false)
        ->assertDontSee('<td class="px-4 py-4 font-medium text-gray-900">2</td>', false);
});
