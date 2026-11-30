<?php

use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('parent can register and is linked to a guardian record', function () {
    Notification::fake();

    $response = $this->post('/register', [
        'first_name' => 'Maria',
        'middle_name' => 'M',
        'last_name' => 'Santos',
        'email' => 'maria@example.com',
        'phone_number' => '09171234567',
        'relationship_to_student' => 'Mother',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect(route('otp.show'));

    $user = User::where('email', 'maria@example.com')->firstOrFail();

    expect($user->role)->toBe('parent')
        ->and($user->name)->toBe('Maria M Santos')
        ->and($user->is_active)->toBeTrue()
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->otp_code)->not->toBeNull();

    Notification::assertSentTo($user, OtpCodeNotification::class);

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('guardians', [
        'first_name' => 'Maria',
        'middle_name' => 'M',
        'last_name' => 'Santos',
        'phone_number' => '09171234567',
        'email' => 'maria@example.com',
        'relationship_to_student' => 'Mother',
    ]);

    $guardian = Guardian::where('email', 'maria@example.com')->firstOrFail();

    expect($guardian->user_id)->toBeNull()
        ->and($user->fresh()->pending_guardian_id)->toBe($guardian->id)
        ->and($user->fresh()->hasPendingRegistration())->toBeTrue();
});

test('student can register and is linked to the matching student record', function () {
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    $student = Student::create([
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'suffix' => 'Jr.',
        'section_id' => $section->id,
        'qr_code' => 'qr-juan-cruz',
        'status' => 'active',
    ]);

    $response = $this->post('/register/student', [
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'suffix' => 'Jr.',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'juan@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect(route('otp.show'));

    $user = User::where('email', 'juan@example.com')->firstOrFail();
    $student->refresh();

    expect($user->role)->toBe('student')
        ->and($user->is_active)->toBeTrue()
        ->and($user->name)->toBe('Juan Dela Cruz Jr.');

    $this->assertAuthenticatedAs($user);

    expect($student->user_id)->toBeNull()
        ->and($user->fresh()->pending_student_id)->toBe($student->id)
        ->and($student->section_id)->toBe($section->id)
        ->and($student->full_name)->toBe('Juan Dela Cruz Jr.');

    $this->assertDatabaseCount('students', 1);
});

test('student registration rejects a suffix that does not match the school record', function () {
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    Student::create([
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'suffix' => 'Jr.',
        'section_id' => $section->id,
        'qr_code' => 'qr-juan-cruz',
        'status' => 'active',
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'suffix' => 'Sr.',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'juan@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('lrn');

    $this->assertDatabaseCount('users', 0);
});

test('student registration rejects details that do not match the school record', function () {
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    Student::create([
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'section_id' => $section->id,
        'qr_code' => 'qr-juan-cruz',
        'status' => 'active',
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789012',
        'first_name' => 'Pedro',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'pedro@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('lrn');

    $this->assertDatabaseCount('users', 0);
});

test('student registration rejects a record that already has an account', function () {
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    $existingUser = User::factory()->create(['role' => 'student', 'is_active' => true]);

    Student::create([
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'section_id' => $section->id,
        'qr_code' => 'qr-juan-cruz',
        'status' => 'active',
        'user_id' => $existingUser->id,
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'other@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('lrn');

    $this->assertDatabaseCount('users', 1);
});

test('student registration requires the section to match the grade level', function () {
    Section::create([
        'name' => 'Grade 9 - Mabini',
        'grade_level' => 'Grade 9',
        'school_year' => '2026-2027',
    ]);

    $gradeTenSection = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'last_name' => 'Cruz',
        'grade_level' => 'Grade 9',
        'section_id' => $gradeTenSection->id,
        'email' => 'juan@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('section_id');

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('students', 0);
});

test('student registration requires a valid lrn and account details', function () {
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    $this->post('/register/student', [
        'lrn' => '12345',
        'first_name' => '',
        'last_name' => '',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'not-an-email',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors(['lrn', 'first_name', 'last_name', 'email', 'password']);

    $this->assertDatabaseCount('users', 0);
});

test('registration page shows both registration tabs', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('Guardian Registration')
        ->assertSee('Student Registration')
        ->assertSee('name="suffix"', false);
});

test('student registration page uses a suffix dropdown and icon groups', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('<select id="suffix" name="suffix"', false)
        ->assertSee('<option value="Jr."', false)
        ->assertSee('<option value="Sr."', false)
        ->assertSee('border-r border-slate-200', false);
});

test('parent registration page offers a role dropdown from the guardian options', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('parent_middle_name', false)
        ->assertSee('name="middle_name"', false)
        ->assertSee('A single middle initial is accepted.')
        ->assertSee('<select id="relationship_to_student" name="relationship_to_student"', false)
        ->assertSee('<option value="Mother"', false)
        ->assertSee('<option value="Father"', false)
        ->assertSee('<option value="Guardian"', false)
        ->assertSee('Your relationship to the student');
});

test('registration requires valid account details', function () {
    $this->post('/register', [
        'first_name' => '',
        'middle_name' => '',
        'last_name' => '',
        'email' => 'not-an-email',
        'phone_number' => '',
        'relationship_to_student' => '',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors(['first_name', 'middle_name', 'last_name', 'email', 'phone_number', 'relationship_to_student', 'password']);

    $this->assertDatabaseCount('users', 0);
});

test('parent registration only accepts a known role', function () {
    $this->post('/register', [
        'first_name' => 'Maria',
        'middle_name' => 'M',
        'last_name' => 'Santos',
        'email' => 'maria@example.com',
        'phone_number' => '09171234567',
        'relationship_to_student' => 'Wizard',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('relationship_to_student');

    $this->assertDatabaseCount('users', 0);
});

test('parent registration enforces a valid mobile number', function () {
    $this->post('/register', [
        'first_name' => 'Maria',
        'middle_name' => 'M',
        'last_name' => 'Santos',
        'email' => 'maria@example.com',
        'phone_number' => '12345',
        'relationship_to_student' => 'Father',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('phone_number');

    $this->assertDatabaseCount('users', 0);
});

test('student registration requires the suffix to match the school record', function () {
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    Student::create([
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'suffix' => 'Jr.',
        'section_id' => $section->id,
        'qr_code' => 'qr-suffix-student',
        'status' => 'active',
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789012',
        'first_name' => 'Juan',
        'middle_name' => 'Dela',
        'last_name' => 'Cruz',
        'suffix' => 'Sr.',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'juan@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('lrn');

    $this->assertDatabaseCount('users', 0);
});

test('verifying the otp links the student account to its school record', function () {
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    $student = Student::create([
        'lrn' => '123456789099',
        'first_name' => 'Maria',
        'middle_name' => 'Dela',
        'last_name' => 'Lopez',
        'section_id' => $section->id,
        'qr_code' => 'qr-maria-lopez',
        'status' => 'active',
    ]);

    $this->post('/register/student', [
        'lrn' => '123456789099',
        'first_name' => 'Maria',
        'middle_name' => 'Dela',
        'last_name' => 'Lopez',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'maria.student@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('otp.show'));

    $user = User::where('email', 'maria.student@example.com')->firstOrFail();

    expect($student->fresh()->user_id)->toBeNull();

    $user->forceFill([
        'otp_code' => Hash::make('123456'),
        'otp_expires_at' => now()->addMinutes(10),
        'otp_attempts' => 0,
    ])->save();

    $this->actingAs($user)
        ->post(route('otp.verify'), ['code' => '123456'])
        ->assertRedirect(route('student.dashboard'));

    expect($student->fresh()->user_id)->toBe($user->id)
        ->and($user->fresh()->email_verified_at)->not->toBeNull()
        ->and($user->fresh()->pending_student_id)->toBeNull();
});

test('an unverified student registration can be retried with the same email', function () {
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    $student = Student::create([
        'lrn' => '123456789098',
        'first_name' => 'Jose',
        'middle_name' => 'Dela',
        'last_name' => 'Reyes',
        'section_id' => $section->id,
        'qr_code' => 'qr-jose-reyes',
        'status' => 'active',
    ]);

    $payload = [
        'lrn' => '123456789098',
        'first_name' => 'Jose',
        'middle_name' => 'Dela',
        'last_name' => 'Reyes',
        'grade_level' => 'Grade 10',
        'section_id' => $section->id,
        'email' => 'jose@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ];

    $this->post('/register/student', $payload)->assertRedirect(route('otp.show'));

    $firstOtp = User::where('email', 'jose@example.com')->firstOrFail()->otp_code;

    $this->post(route('otp.cancel'));

    $this->post('/register/student', $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('otp.show'));

    expect(User::where('email', 'jose@example.com')->count())->toBe(1)
        ->and(User::where('email', 'jose@example.com')->firstOrFail()->otp_code)->not->toBe($firstOtp)
        ->and($student->fresh()->user_id)->toBeNull();

    expect(User::where('email', 'jose@example.com')->firstOrFail()->pending_student_id)->toBe($student->id);
});
