<?php

use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('redirects guests from account settings to the login page', function () {
    $this->get(route('account-settings.edit'))->assertRedirect(route('login'));
});

it('shows the account settings page to every role', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'is_active' => true]);

    $this->actingAs($user)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('Account Settings')
        ->assertSee('Notifications')
        ->assertSee('Logout')
        ->assertSee($user->email);
})->with(['admin', 'sub_admin', 'student', 'parent', 'guard']);

it('shows linked student information in account settings', function () {
    $user = User::factory()->create(['role' => 'student', 'is_active' => true]);
    $section = Section::create([
        'name' => 'Grade 7 - Rizal',
        'grade_level' => 'Grade 7',
        'school_year' => '2026-2027',
    ]);
    $student = Student::create([
        'lrn' => '123456789097',
        'first_name' => 'Portal',
        'last_name' => 'Student',
        'section_id' => $section->id,
        'qr_code' => 'qr-portal-student',
        'status' => 'active',
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('Information')
        ->assertDontSee('Account Information')
        ->assertDontSee('Student Information')
        ->assertSee($student->full_name)
        ->assertSee($student->lrn)
        ->assertSee($section->grade_level)
        ->assertSee($section->name);
});

it('shows linked guardians as read-only profile links in student account settings', function () {
    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);
    $section = Section::create([
        'name' => 'Grade 7 - Rizal',
        'grade_level' => 'Grade 7',
        'school_year' => '2026-2027',
    ]);
    $student = Student::create([
        'lrn' => '123456789096',
        'first_name' => 'Portal',
        'last_name' => 'Student',
        'section_id' => $section->id,
        'qr_code' => 'qr-portal-student-guardian-link',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);
    $guardian = Guardian::create([
        'first_name' => 'Linked',
        'last_name' => 'Guardian',
        'phone_number' => '09171234567',
        'relationship_to_student' => 'Mother',
        'status' => 'active',
    ]);
    $guardian->students()->attach($student);

    $this->actingAs($studentUser)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('Linked Parents / Guardians')
        ->assertSee('Linked Guardian')
        ->assertSee('Mother')
        ->assertSee(route('student.guardians.profile', $guardian), false);
});

it('shows linked students as read-only profile links in parent account settings', function () {
    $parentUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $guardian = Guardian::create([
        'first_name' => 'Linked',
        'last_name' => 'Guardian',
        'phone_number' => '09171234567',
        'email' => $parentUser->email,
        'status' => 'active',
        'user_id' => $parentUser->id,
    ]);
    $section = Section::create([
        'name' => 'Grade 7 - Rizal',
        'grade_level' => 'Grade 7',
        'school_year' => '2026-2027',
    ]);
    $student = Student::create([
        'lrn' => '123456789095',
        'first_name' => 'Linked',
        'last_name' => 'Student',
        'section_id' => $section->id,
        'qr_code' => 'qr-parent-account-student-link',
        'status' => 'active',
    ]);
    $guardian->students()->attach($student);

    $this->actingAs($parentUser)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('Linked Students')
        ->assertSee('Linked Student')
        ->assertSee(route('parent.students.profile', $student), false);
});

it('redirects the old student profile page to account settings', function () {
    $user = User::factory()->create(['role' => 'student', 'is_active' => true]);

    $this->actingAs($user)
        ->get(route('student.profile'))
        ->assertRedirect(route('account-settings.edit'));
});

it('updates only the signed-in users own account', function () {
    $user = User::factory()->create(['role' => 'admin', 'name' => 'Old Name']);
    $otherUser = User::factory()->create(['role' => 'guard', 'name' => 'Other User']);

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'name' => 'New Name',
            'email' => $user->email,
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('New Name')
        ->and($otherUser->fresh()->name)->toBe('Other User')
        ->and($otherUser->fresh()->email)->not->toBe($user->email);
});

it('updates the linked guardian record when a guardian changes their account name', function () {
    $user = User::factory()->create(['role' => 'parent', 'name' => 'Old Guardian']);
    $guardian = Guardian::create([
        'first_name' => 'Old',
        'last_name' => 'Guardian',
        'phone_number' => '09171234567',
        'email' => $user->email,
        'status' => 'active',
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('account-settings.update'), ['name' => 'Updated Guardian Name'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Updated Guardian Name')
        ->and($guardian->fresh()->first_name)->toBe('Updated')
        ->and($guardian->fresh()->middle_name)->toBe('Guardian')
        ->and($guardian->fresh()->last_name)->toBe('Name');

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'guardians']))
        ->assertOk()
        ->assertSee('Updated Guardian Name');
});

it('updates the linked student record when a student changes their account name', function () {
    $user = User::factory()->create(['role' => 'student', 'name' => 'Old Student Name']);
    $section = Section::create([
        'name' => 'Grade 7 - Rizal',
        'grade_level' => 'Grade 7',
        'school_year' => '2026-2027',
    ]);
    $student = Student::create([
        'lrn' => '123456789098',
        'first_name' => 'Old',
        'middle_name' => 'Student',
        'last_name' => 'Name',
        'section_id' => $section->id,
        'qr_code' => 'qr-account-settings-name',
        'status' => 'active',
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('account-settings.update'), ['name' => 'Updated Student Full Name'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Updated Student Full Name')
        ->and($student->fresh()->first_name)->toBe('Updated')
        ->and($student->fresh()->middle_name)->toBe('Student Full')
        ->and($student->fresh()->last_name)->toBe('Name');

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'students']))
        ->assertOk()
        ->assertSee('Updated Student Full Name');
});

it('does not let non-admin accounts change their email address', function () {
    $user = User::factory()->create(['role' => 'parent', 'email' => 'parent@example.com']);

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'name' => $user->name,
            'email' => 'someone-else@example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->email)->toBe('parent@example.com');
});

it('emails a verification code before changing an admin email', function () {
    Notification::fake();

    $user = User::factory()->create(['role' => 'admin', 'email' => 'admin@example.com']);
    $code = null;

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'name' => $user->name,
            'email' => 'new-admin@example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect($user->fresh()->email)->toBe('admin@example.com');

    Notification::assertSentOnDemand(
        OtpCodeNotification::class,
        function (OtpCodeNotification $notification, array $channels, $notifiable) use (&$code): bool {
            $code = $notification->code;

            return $notifiable->routes['mail'] === 'new-admin@example.com';
        }
    );

    $this->actingAs($user)
        ->post(route('account-settings.email.verify'), ['email_code' => $code])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->email)->toBe('new-admin@example.com');
});

it('rejects the wrong code for an admin email change', function () {
    Notification::fake();

    $user = User::factory()->create(['role' => 'admin', 'email' => 'admin@example.com']);

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'name' => $user->name,
            'email' => 'new-admin@example.com',
        ]);

    $this->actingAs($user)
        ->post(route('account-settings.email.verify'), ['email_code' => '000000'])
        ->assertSessionHasErrors('email_code');

    expect($user->fresh()->email)->toBe('admin@example.com');
});

it('does not allow another users email address', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $otherUser = User::factory()->create(['role' => 'student']);

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'name' => $user->name,
            'email' => $otherUser->email,
        ])
        ->assertSessionHasErrors('email');
});

it('changes the password without asking for the current password', function () {
    $user = User::factory()->create(['role' => 'student']);

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'name' => $user->name,
            'new_password' => 'New-secret-password1!',
            'new_password_confirmation' => 'New-secret-password1!',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('New-secret-password1!', $user->fresh()->password))->toBeTrue();
});

it('enforces the stronger password policy', function () {
    $user = User::factory()->create(['role' => 'guard']);

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'name' => $user->name,
            'new_password' => 'weakpass',
            'new_password_confirmation' => 'weakpass',
        ])
        ->assertSessionHasErrors('new_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('saves separate first, middle and last names for students in uppercase', function () {
    $section = Section::create([
        'name' => 'Grade 8 - Luna',
        'grade_level' => 'Grade 8',
        'school_year' => '2026-2027',
    ]);

    $user = User::factory()->create(['role' => 'student', 'name' => 'Old Student Name']);
    $student = Student::create([
        'lrn' => '123456789098',
        'first_name' => 'Old',
        'middle_name' => 'Student',
        'last_name' => 'Name',
        'suffix' => 'Jr.',
        'section_id' => $section->id,
        'qr_code' => 'split-name-student-qr',
        'status' => 'active',
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'first_name' => 'juan',
            'middle_name' => 'dela  cruz',
            'last_name' => 'santos',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('JUAN DELA CRUZ SANTOS Jr.')
        ->and($student->fresh()->first_name)->toBe('JUAN')
        ->and($student->fresh()->middle_name)->toBe('DELA CRUZ')
        ->and($student->fresh()->last_name)->toBe('SANTOS')
        ->and($student->fresh()->suffix)->toBe('Jr.');
});

it('saves separate first and last names for guardians and shows them in the admin table', function () {
    $user = User::factory()->create(['role' => 'parent', 'name' => 'Old Guardian']);
    $guardian = Guardian::create([
        'first_name' => 'Old',
        'middle_name' => 'G',
        'last_name' => 'Guardian',
        'phone_number' => '09171234567',
        'status' => 'active',
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('account-settings.update'), [
            'first_name' => 'maria',
            'middle_name' => 'clara',
            'last_name' => 'santos',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('MARIA CLARA SANTOS')
        ->and($guardian->fresh()->first_name)->toBe('MARIA')
        ->and($guardian->fresh()->middle_name)->toBe('CLARA')
        ->and($guardian->fresh()->last_name)->toBe('SANTOS');

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'guardians']))
        ->assertOk()
        ->assertSee('MARIA CLARA SANTOS');
});

it('shows split name inputs only for students and guardians', function () {
    $section = Section::create([
        'name' => 'Grade 7 - Rizal',
        'grade_level' => 'Grade 7',
        'school_year' => '2026-2027',
    ]);

    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);
    Student::create([
        'lrn' => '123456789099',
        'first_name' => 'SPLIT',
        'middle_name' => 'S',
        'last_name' => 'STUDENT',
        'section_id' => $section->id,
        'qr_code' => 'split-input-student-qr',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $guardianUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    Guardian::create([
        'first_name' => 'SPLIT',
        'middle_name' => 'S',
        'last_name' => 'GUARDIAN',
        'phone_number' => '09171234568',
        'status' => 'active',
        'user_id' => $guardianUser->id,
    ]);

    foreach ([$studentUser, $guardianUser] as $user) {
        $this->actingAs($user)
            ->get(route('account-settings.edit'))
            ->assertOk()
            ->assertSee('name="first_name"', false)
            ->assertSee('name="middle_name"', false)
            ->assertSee('name="last_name"', false)
            ->assertDontSee('name="name"', false)
            ->assertSee('data-uppercase', false);
    }

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('name="name"', false)
        ->assertDontSee('name="first_name"', false)
        ->assertDontSee('name="last_name"', false);
});

it('requires both first and last name when a student uses the split fields', function () {
    $user = User::factory()->create(['role' => 'student', 'name' => 'Only First']);

    $this->actingAs($user)
        ->put(route('account-settings.update'), ['first_name' => 'JUAN'])
        ->assertSessionHasErrors('last_name');

    $this->actingAs($user)
        ->put(route('account-settings.update'), ['last_name' => 'SANTOS'])
        ->assertSessionHasErrors('first_name');
});
