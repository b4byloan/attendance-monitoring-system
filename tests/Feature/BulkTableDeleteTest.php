<?php

use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;

function bulkDeleteAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

function bulkDeleteSection(string $name): Section
{
    return Section::create([
        'name' => $name,
        'grade_level' => 'Grade 7',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);
}

it('deletes only the selected subjects from the subjects table', function () {
    $admin = bulkDeleteAdmin();
    $subjects = Subject::factory()->count(3)->create();

    $this->actingAs($admin)
        ->delete(route('admin.subjects.bulk-destroy'), [
            'ids' => [$subjects[0]->id, $subjects[1]->id],
        ])
        ->assertRedirect(route('admin.subjects.index'))
        ->assertSessionHas('success');

    expect(Subject::pluck('id')->all())->toBe([$subjects[2]->id]);
});

it('skips sections that still have students when bulk deleting', function () {
    $admin = bulkDeleteAdmin();
    $emptySection = bulkDeleteSection('Grade 7 - Empty');
    $occupiedSection = bulkDeleteSection('Grade 7 - Occupied');

    Student::create([
        'lrn' => '123456789012',
        'first_name' => 'Bulk',
        'last_name' => 'Student',
        'section_id' => $occupiedSection->id,
        'qr_code' => 'bulk-delete-student-qr',
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.sections.bulk-destroy'), [
            'ids' => [$emptySection->id, $occupiedSection->id],
        ])
        ->assertRedirect(route('admin.sections.index'))
        ->assertSessionHas('success')
        ->assertSessionHas('error');

    expect(Section::pluck('id')->all())->toBe([$occupiedSection->id]);
});

it('deletes only the selected accounts from the users table', function () {
    $admin = bulkDeleteAdmin();
    $deletedTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
    $keptTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
    $studentAccount = User::factory()->create(['role' => 'student', 'is_active' => true]);

    $this->actingAs($admin)
        ->delete(route('admin.users.bulk-destroy'), [
            'tab' => 'teachers',
            'ids' => [$deletedTeacher->id, $studentAccount->id],
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'teachers']))
        ->assertSessionHas('success');

    expect(User::where('role', 'teacher')->pluck('id')->all())->toBe([$keptTeacher->id])
        ->and(User::find($studentAccount->id))->not->toBeNull();
});
