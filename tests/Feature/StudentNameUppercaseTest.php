<?php

use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

function studentNameFixture(): array
{
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    return [$admin, $section];
}

it('uppercases names and requires a middle name or initial on the admin student form', function () {
    [$admin] = studentNameFixture();

    $response = $this->actingAs($admin)->get(route('admin.students.index'));

    $response->assertOk()
        ->assertSee('Middle Name or Initial')
        ->assertSee('A single initial is accepted.', false)
        ->assertSee('placeholder="Middle name or initial (e.g. Dela Cruz or D)"', false);

    $html = $response->getContent();

    expect(substr_count($html, 'data-uppercase'))->toBeGreaterThanOrEqual(3)
        ->and(preg_match('/name="middle_name"[^>]*required/', $html))->toBe(1);
});

it('rejects an admin-created student without a middle name', function () {
    [$admin, $section] = studentNameFixture();

    $this->actingAs($admin)
        ->post(route('admin.students.store'), [
            'lrn' => '123456789701',
            'first_name' => 'No',
            'last_name' => 'Middle',
            'section_id' => $section->id,
        ])
        ->assertSessionHasErrors('middle_name');

    $this->assertDatabaseMissing('students', ['lrn' => '123456789701']);

    $this->actingAs($admin)
        ->post(route('admin.students.store'), [
            'lrn' => '123456789701',
            'first_name' => 'Has',
            'middle_name' => 'D',
            'last_name' => 'Name',
            'section_id' => $section->id,
        ])
        ->assertRedirect(route('admin.students.index'));

    $this->assertDatabaseHas('students', [
        'lrn' => '123456789701',
        'middle_name' => 'D',
    ]);
});

it('asks for a middle name or initial and uppercases names on the registration page', function () {
    studentNameFixture();

    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSee('Middle name or initial')
        ->assertSee('A single initial is accepted.', false)
        ->assertSee('placeholder="Middle name or initial (e.g. Dela Cruz or D)"', false);

    $html = $response->getContent();

    expect(substr_count($html, 'data-uppercase'))->toBeGreaterThanOrEqual(3)
        ->and(preg_match('/name="middle_name"[^>]*required/', $html))->toBe(1);
});

it('requires a middle name when a student registers', function () {
    Notification::fake();

    [, $section] = studentNameFixture();

    Student::create([
        'lrn' => '123456789705',
        'first_name' => 'NORA',
        'middle_name' => 'MIDDLE',
        'last_name' => 'NAME',
        'section_id' => $section->id,
        'qr_code' => 'qr-no-middle-registration',
        'status' => 'active',
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789705',
        'first_name' => 'NORA',
        'last_name' => 'NAME',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'no.middle@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('middle_name');

    expect(User::where('email', 'no.middle@example.com')->exists())->toBeFalse();
});

it('matches a registration even when the letter case and spacing differ', function () {
    Notification::fake();

    [, $section] = studentNameFixture();

    Student::create([
        'lrn' => '123456789702',
        'first_name' => 'JUAN',
        'middle_name' => 'DELA CRUZ',
        'last_name' => 'CRUZ',
        'suffix' => 'Jr.',
        'section_id' => $section->id,
        'qr_code' => 'qr-case-tolerant',
        'status' => 'active',
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789702',
        'first_name' => '  juan ',
        'middle_name' => ' dela  cruz ',
        'last_name' => 'cruz',
        'suffix' => 'Jr.',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'case.tolerant@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('otp.show'));

    expect(User::where('email', 'case.tolerant@example.com')->exists())->toBeTrue();
});

it('accepts a middle initial when it matches the stored full middle name during registration', function () {
    Notification::fake();

    [, $section] = studentNameFixture();

    Student::create([
        'lrn' => '123456789706',
        'first_name' => 'JUAN',
        'middle_name' => 'DELA CRUZ',
        'last_name' => 'SANTOS',
        'section_id' => $section->id,
        'qr_code' => 'qr-middle-initial-registration',
        'status' => 'active',
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789706',
        'first_name' => 'Juan',
        'middle_name' => 'D.',
        'last_name' => 'Santos',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'middle.initial@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('otp.show'));

    expect(User::where('email', 'middle.initial@example.com')->exists())->toBeTrue();
});

it('compares grade levels by their number when matching records', function () {
    [, $section] = studentNameFixture();

    $student = Student::create([
        'lrn' => '123456789703',
        'first_name' => 'ANA',
        'middle_name' => 'DELA',
        'last_name' => 'SANTOS',
        'section_id' => $section->id,
        'qr_code' => 'qr-grade-tolerance',
        'status' => 'active',
    ]);

    $matched = Student::matchSchoolRecord(
        lrn: '123456789703',
        firstName: 'ana',
        lastName: 'santos',
        sectionId: $section->id,
        gradeLevel: '10',
        middleName: 'dela',
    );

    expect($matched?->id)->toBe($student->id);
});

it('requires a middle name or initial for student accounts in the unified add-user form', function () {
    [$admin, $section] = studentNameFixture();

    $response = $this->actingAs($admin)->get(route('admin.users.index', ['tab' => 'students']));

    $response->assertOk()
        ->assertSee('data-uppercase="student"', false)
        ->assertSee('data-required-for="student"', false);

    $html = $response->getContent();

    expect(preg_match('/name="middle_name"[^>]*data-required-for="student guardian"/', $html))->toBe(1);

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'student',
            'first_name' => 'No',
            'last_name' => 'Middle',
            'lrn' => '123456789704',
            'section_id' => $section->id,
        ])
        ->assertSessionHasErrors('middle_name');

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'student',
            'first_name' => 'Has',
            'middle_name' => 'H',
            'last_name' => 'Initial',
            'lrn' => '123456789704',
            'section_id' => $section->id,
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'students']));

    $this->assertDatabaseHas('students', [
        'lrn' => '123456789704',
        'middle_name' => 'H',
    ]);
});
