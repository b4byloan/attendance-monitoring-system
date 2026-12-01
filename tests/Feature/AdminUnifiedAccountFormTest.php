<?php

use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

function unifiedAccountFixture(): array
{
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $section = Section::create([
        'name' => 'Grade 9 - Del Pilar',
        'grade_level' => 'Grade 9',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    return [$admin, $section];
}

it('renders one unified add-user form on every users tab that can create users', function () {
    [$admin] = unifiedAccountFixture();

    foreach (['students', 'teachers', 'admin', 'guard'] as $tab) {
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['tab' => $tab]))
            ->assertOk()
            ->assertSee('add-user-modal', false)
            ->assertSee('data-account-type', false)
            ->assertSee('data-account-panel="all"', false)
            ->assertSee('data-account-panel="student"', false)
            ->assertDontSee('data-account-panel="guardian"', false)
            ->assertSee('data-account-panel="teacher admin guard"', false)
            ->assertSee('data-account-panel="teacher"', false)
            ->assertSee('value="Teacher"', false)
            ->assertSee('data-account-preview', false)
            ->assertSee('The form below changes automatically', false)
            ->assertDontSee('add-student-modal', false)
            ->assertDontSee('add-guardian-modal', false);
    }
});

it('does not offer guardian creation from the guardians tab', function () {
    [$admin] = unifiedAccountFixture();

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'guardians']))
        ->assertOk()
        ->assertDontSee('add-user-modal', false)
        ->assertDontSee('data-account-panel="guardian"', false)
        ->assertDontSee('Add User');

    expect(Route::has('admin.guardians.create'))->toBeFalse()
        ->and(Route::has('admin.guardians.store'))->toBeFalse();
});

it('prefixes teachers created from the standalone add-user form with the default honorific', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('data-teacher-honorific', false)
        ->assertSee('value="Teacher"', false);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane.doe.teacher@example.com',
            'password' => 'Secret-password1!',
            'password_confirmation' => 'Secret-password1!',
            'role' => 'teacher',
            'honorific' => 'Teacher',
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'teachers']));

    expect(User::where('email', 'jane.doe.teacher@example.com')->value('name'))->toBe('Teacher Jane Doe');
});

it('creates a student from the unified form', function () {
    [$admin, $section] = unifiedAccountFixture();

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'student',
            'first_name' => 'Unified',
            'middle_name' => 'M',
            'last_name' => 'Student',
            'suffix' => 'Jr.',
            'lrn' => '123456789045',
            'section_id' => $section->id,
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'students']));

    $student = Student::where('lrn', '123456789045')->firstOrFail();

    expect($student->first_name)->toBe('Unified')
        ->and($student->suffix)->toBe('Jr.')
        ->and($student->section_id)->toBe($section->id)
        ->and($student->status)->toBe('active')
        ->and($student->qr_code)->not->toBeEmpty();
});

it('rejects guardian account creation through the unified form', function () {
    [$admin] = unifiedAccountFixture();

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'guardian',
            'first_name' => 'Unified',
            'middle_name' => 'M',
            'last_name' => 'Guardian',
            'email' => 'guardian.unified@example.com',
            'phone_number' => '09171234567',
            'relationship_to_student' => 'Mother',
        ])
        ->assertSessionHasErrors('account_type');

    expect(Guardian::where('email', 'guardian.unified@example.com')->exists())->toBeFalse();
});

it('creates staff accounts from the unified form and assigns teacher sections', function () {
    [$admin, $section] = unifiedAccountFixture();

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'teacher',
            'honorific' => 'Teacher',
            'first_name' => 'Jane',
            'middle_name' => 'Q',
            'last_name' => 'Teacher',
            'email' => 'jane.teacher@example.com',
            'password' => 'Secret-password1!',
            'password_confirmation' => 'Secret-password1!',
            'section_ids' => [$section->id],
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'teachers']));

    $teacher = User::where('email', 'jane.teacher@example.com')->firstOrFail();

    expect($teacher->name)->toBe('Teacher Jane Q Teacher')
        ->and($teacher->role)->toBe('teacher')
        ->and($teacher->is_active)->toBeTrue()
        ->and($teacher->sections->pluck('id')->all())->toBe([$section->id]);

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'guard',
            'first_name' => 'Gate',
            'last_name' => 'Keeper',
            'email' => 'gate.keeper@example.com',
            'password' => 'Secret-password1!',
            'password_confirmation' => 'Secret-password1!',
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'guard']));

    expect(User::where('email', 'gate.keeper@example.com')->value('role'))->toBe('guard');
});

it('validates only the fields that belong to the selected account type', function () {
    [$admin, $section] = unifiedAccountFixture();

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'student',
            'first_name' => 'No',
            'middle_name' => 'Only',
            'last_name' => 'Section',
            'lrn' => '123456789046',
        ])
        ->assertSessionHasErrors(['section_id'])
        ->assertSessionDoesntHaveErrors(['email', 'password']);

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'teacher',
            'honorific' => 'Teacher',
            'first_name' => 'No',
            'last_name' => 'Email',
            'section_ids' => [$section->id],
        ])
        ->assertSessionHasErrors(['email', 'password'])
        ->assertSessionDoesntHaveErrors(['lrn', 'section_id']);

    expect(Student::where('lrn', '123456789046')->exists())->toBeFalse();
});

it('keeps guardian management working without guardian creation', function () {
    [$admin] = unifiedAccountFixture();

    $guardian = Guardian::create([
        'first_name' => 'Maria',
        'middle_name' => 'M',
        'last_name' => 'Santos',
        'phone_number' => '09171234567',
        'email' => 'managed.guardian@example.com',
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.guardians.show', $guardian))
        ->assertOk()
        ->assertSee('Maria M Santos');

    $this->actingAs($admin)
        ->put(route('admin.guardians.update', $guardian), [
            'first_name' => 'Maria',
            'middle_name' => 'M',
            'last_name' => 'Santos',
            'phone_number' => '09171234567',
            'email' => 'managed.guardian@example.com',
            'relationship_to_student' => 'Mother',
        ])
        ->assertRedirect(route('admin.guardians.show', $guardian));

    expect($guardian->fresh()->relationship_to_student)->toBe('Mother');
});

it('rejects unknown account types and invalid student data', function () {
    [$admin, $section] = unifiedAccountFixture();

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'wizard',
            'first_name' => 'Bad',
            'last_name' => 'Type',
        ])
        ->assertSessionHasErrors('account_type');

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'student',
            'first_name' => 'Bad',
            'middle_name' => 'Suffix',
            'last_name' => 'Suffix',
            'suffix' => 'Esq.',
            'lrn' => '123456789047',
            'section_id' => $section->id,
        ])
        ->assertSessionHasErrors('suffix');

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'student',
            'first_name' => 'Bad',
            'middle_name' => 'Lrn',
            'last_name' => 'Lrn',
            'lrn' => 'not-digits',
            'section_id' => $section->id,
        ])
        ->assertSessionHasErrors('lrn');
});
