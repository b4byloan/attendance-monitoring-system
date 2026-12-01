<?php

use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;

function alternativeLoginFixture(): array
{
    $section = Section::create([
        'name' => 'Grade 12 - Del Pilar',
        'grade_level' => 'Grade 12',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    $studentUser = User::factory()->create([
        'role' => 'student',
        'is_active' => true,
        'email' => 'juan.cruz@school.test',
        'password' => 'Password123!',
    ]);

    $student = Student::create([
        'lrn' => '123456789901',
        'first_name' => 'JUAN',
        'middle_name' => 'DELA',
        'last_name' => 'CRUZ',
        'section_id' => $section->id,
        'qr_code' => 'alternative-login-student-qr',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $guardianUser = User::factory()->create([
        'role' => 'parent',
        'is_active' => true,
        'email' => 'maria.cruz@school.test',
        'password' => 'Password123!',
    ]);

    $guardian = Guardian::create([
        'first_name' => 'MARIA',
        'middle_name' => 'D',
        'last_name' => 'CRUZ',
        'phone_number' => '09171234567',
        'email' => 'maria.cruz@school.test',
        'relationship_to_student' => 'Mother',
        'status' => 'active',
        'user_id' => $guardianUser->id,
    ]);

    $guardian->students()->attach($student->id);

    return [$section, $studentUser, $student, $guardianUser, $guardian];
}

it('shows the alternative identifiers on the login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Email, LRN, or mobile number')
        ->assertSee('name="email"', false)
        ->assertSee('type="text"', false);
});

it('signs a student in with their lrn and password', function () {
    [, $studentUser, $student] = alternativeLoginFixture();

    $this->post('/login', [
        'email' => $student->lrn,
        'password' => 'Password123!',
    ])->assertRedirect(route('student.dashboard'));

    $this->assertAuthenticatedAs($studentUser);
});

it('signs a student in with an lrn typed with spaces or dashes', function () {
    [, $studentUser] = alternativeLoginFixture();

    $this->post('/login', [
        'email' => '1234-5678-9901',
        'password' => 'Password123!',
    ])->assertRedirect(route('student.dashboard'));

    $this->assertAuthenticatedAs($studentUser);
});

it('signs a guardian in with their registered mobile number', function (string $phone) {
    [, , , $guardianUser] = alternativeLoginFixture();

    $this->post('/login', [
        'email' => $phone,
        'password' => 'Password123!',
    ])->assertRedirect(route('parent.dashboard'));

    $this->assertAuthenticatedAs($guardianUser);
})->with([
    '09171234567',
    '9171234567',
    '+63 917 123 4567',
    '0917-123-4567',
]);

it('still signs in with the email address', function () {
    [, $studentUser] = alternativeLoginFixture();

    $this->post('/login', [
        'email' => 'juan.cruz@school.test',
        'password' => 'Password123!',
    ])->assertRedirect(route('student.dashboard'));

    $this->assertAuthenticatedAs($studentUser);
});

it('rejects an lrn with the wrong password', function () {
    [, , $student] = alternativeLoginFixture();

    $this->post('/login', [
        'email' => $student->lrn,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rejects a mobile number that is not linked to an account', function () {
    alternativeLoginFixture();

    $this->post('/login', [
        'email' => '09999999999',
        'password' => 'Password123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rejects unknown identifiers without revealing which accounts exist', function () {
    alternativeLoginFixture();

    $this->post('/login', [
        'email' => 'not-a-real-login',
        'password' => 'Password123!',
    ])->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

it('keeps inactive accounts blocked when signing in with an lrn', function () {
    [, $studentUser, $student] = alternativeLoginFixture();
    $studentUser->update(['is_active' => false]);

    $this->post('/login', [
        'email' => $student->lrn,
        'password' => 'Password123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not authenticate through an lrn linked to a non-student account', function () {
    [, , $student] = alternativeLoginFixture();

    $parentUser = User::factory()->create([
        'role' => 'parent',
        'is_active' => true,
        'password' => 'Password123!',
    ]);
    $student->update(['user_id' => $parentUser->id]);

    $this->post('/login', [
        'email' => $student->lrn,
        'password' => 'Password123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not authenticate through a mobile number linked to a non-guardian account', function () {
    [, , , , $guardian] = alternativeLoginFixture();

    $teacherUser = User::factory()->create([
        'role' => 'teacher',
        'is_active' => true,
        'password' => 'Password123!',
    ]);
    $guardian->update(['user_id' => $teacherUser->id]);

    $this->post('/login', [
        'email' => '09171234567',
        'password' => 'Password123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
