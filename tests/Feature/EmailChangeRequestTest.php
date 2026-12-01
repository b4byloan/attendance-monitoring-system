<?php

use App\Models\EmailChangeRequest;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Notifications\EmailChangeLinkNotification;
use App\Notifications\EmailChangeRequestedNotification;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Facades\Notification;

function emailChangeFixture(): array
{
    $admin = User::factory()->create([
        'role' => 'admin',
        'is_active' => true,
        'email' => 'admin@school.test',
    ]);

    $section = Section::create([
        'name' => 'Grade 11 - Mabini',
        'grade_level' => 'Grade 11',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    $studentUser = User::factory()->create([
        'role' => 'student',
        'is_active' => true,
        'name' => 'Zenith Santos',
        'email' => 'zenith.santos@school.test',
    ]);

    $student = Student::create([
        'lrn' => '123456789801',
        'first_name' => 'ZENITH',
        'middle_name' => 'OLD',
        'last_name' => 'SANTOS',
        'section_id' => $section->id,
        'qr_code' => 'email-change-student-qr',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $guardianUser = User::factory()->create([
        'role' => 'parent',
        'is_active' => true,
        'name' => 'Maria Santos',
        'email' => 'maria.santos@school.test',
    ]);

    $guardian = Guardian::create([
        'first_name' => 'MARIA',
        'middle_name' => 'OLD',
        'last_name' => 'SANTOS',
        'phone_number' => '09171234567',
        'email' => 'maria.santos@school.test',
        'relationship_to_student' => 'Mother',
        'status' => 'active',
        'user_id' => $guardianUser->id,
    ]);
    $guardian->students()->attach($student->id);

    return [$admin, $section, $studentUser, $student, $guardianUser, $guardian];
}

/**
 * Build a pending Gmail change request without going through the request page.
 */
function pendingEmailChangeFor(User $user, string $newEmail, ?string $token = null): EmailChangeRequest
{
    return EmailChangeRequest::create([
        'user_id' => $user->id,
        'current_email' => $user->email,
        'new_email' => $newEmail,
        'token' => $token ?? str_repeat(substr((string) $user->id, 0, 1), 64),
        'status' => 'pending',
        'requested_at' => now(),
    ]);
}

it('shows a middle name field in account settings only for students and guardians', function () {
    [$admin, , $studentUser, , $guardianUser] = emailChangeFixture();

    $this->actingAs($studentUser)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('name="middle_name"', false)
        ->assertSee('data-uppercase', false);

    $this->actingAs($guardianUser)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('name="middle_name"', false);

    $this->actingAs($admin)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertDontSee('name="middle_name"', false);
});

it('saves the middle name on the student record in uppercase and keeps the account name in sync', function () {
    [, , $studentUser, $student] = emailChangeFixture();

    $this->actingAs($studentUser)
        ->put(route('account-settings.update'), [
            'name' => 'Zenith Santos',
            'middle_name' => 'dela cruz',
        ])
        ->assertSessionHasNoErrors();

    expect($student->fresh()->middle_name)->toBe('DELA CRUZ')
        ->and($studentUser->fresh()->name)->toBe('Zenith DELA CRUZ Santos')
        ->and($studentUser->fresh()->email)->toBe('zenith.santos@school.test');
});

it('saves the middle name on the guardian record in uppercase', function () {
    [, , , , $guardianUser, $guardian] = emailChangeFixture();

    $this->actingAs($guardianUser)
        ->put(route('account-settings.update'), [
            'name' => 'Maria Santos',
            'middle_name' => 'b',
        ])
        ->assertSessionHasNoErrors();

    expect($guardian->fresh()->middle_name)->toBe('B')
        ->and($guardianUser->fresh()->name)->toBe('Maria B Santos');
});

it('offers the request here gmail link to students and guardians only', function () {
    [$admin, , $studentUser, , $guardianUser] = emailChangeFixture();

    $this->actingAs($studentUser)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('or request here')
        ->assertSee(route('account-settings.email.request'), false);

    $this->actingAs($guardianUser)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('or request here');

    $this->actingAs($admin)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertDontSee('or request here');
});

it('blocks accounts that are not students or guardians from the gmail request page', function () {
    [$admin] = emailChangeFixture();

    $this->actingAs($admin)
        ->get(route('account-settings.email.request'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('account-settings.email.request.store'), ['new_email' => 'someone@gmail.com'])
        ->assertForbidden();
});

it('records a gmail change request, notifies the admin and emails the change link', function () {
    Notification::fake();

    [$admin, , $studentUser] = emailChangeFixture();

    $this->actingAs($studentUser)
        ->post(route('account-settings.email.request.store'), [
            'new_email' => 'zenith.new@gmail.com',
        ])
        ->assertRedirect(route('account-settings.edit'))
        ->assertSessionHasNoErrors();

    $changeRequest = EmailChangeRequest::firstOrFail();

    expect($changeRequest->status)->toBe('pending')
        ->and($changeRequest->current_email)->toBe('zenith.santos@school.test')
        ->and($changeRequest->new_email)->toBe('zenith.new@gmail.com');

    Notification::assertSentTo($admin, EmailChangeRequestedNotification::class);

    Notification::assertSentOnDemand(
        EmailChangeLinkNotification::class,
        function (EmailChangeLinkNotification $notification, array $channels, $notifiable) use ($changeRequest): bool {
            return $notifiable->routes['mail'] === 'zenith.santos@school.test'
                && $notification->url === route('account-settings.email.change', $changeRequest);
        }
    );
});

it('rejects a new gmail that is already used by another account', function () {
    Notification::fake();

    [, , $studentUser] = emailChangeFixture();

    $this->actingAs($studentUser)
        ->post(route('account-settings.email.request.store'), [
            'new_email' => 'maria.santos@school.test',
        ])
        ->assertSessionHasErrors('new_email');

    $this->assertDatabaseCount('email_change_requests', 0);
});

it('shows the email change form with current email, new email, password and confirmation', function () {
    [, , $studentUser] = emailChangeFixture();

    $changeRequest = pendingEmailChangeFor($studentUser, 'zenith.new@gmail.com');

    $this->actingAs($studentUser)
        ->get(route('account-settings.email.change', $changeRequest))
        ->assertOk()
        ->assertSee('name="current_email"', false)
        ->assertSee('name="new_email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('Requested New Email');
});

it('rejects the email change form when the password is wrong', function () {
    Notification::fake();

    [, , $studentUser] = emailChangeFixture();

    $changeRequest = pendingEmailChangeFor($studentUser, 'zenith.new@gmail.com');

    $this->actingAs($studentUser)
        ->post(route('account-settings.email.change.update', $changeRequest), [
            'current_email' => 'zenith.santos@school.test',
            'new_email' => 'zenith.new@gmail.com',
            'password' => 'not-the-password',
            'password_confirmation' => 'not-the-password',
        ])
        ->assertSessionHasErrors('password');

    Notification::assertNothingSent();
});

it('rejects a current email that does not belong to the account', function () {
    Notification::fake();

    [, , $studentUser] = emailChangeFixture();

    $changeRequest = pendingEmailChangeFor($studentUser, 'zenith.new@gmail.com');

    $this->actingAs($studentUser)
        ->post(route('account-settings.email.change.update', $changeRequest), [
            'current_email' => 'someone.else@school.test',
            'new_email' => 'zenith.new@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertSessionHasErrors('current_email');

    Notification::assertNothingSent();
});

it('emails a one-time password to the new gmail and only changes it after verification', function () {
    Notification::fake();

    [, , , , $guardianUser, $guardian] = emailChangeFixture();

    $changeRequest = pendingEmailChangeFor($guardianUser, 'maria.new@gmail.com');

    $this->actingAs($guardianUser)
        ->post(route('account-settings.email.change.update', $changeRequest), [
            'current_email' => 'maria.santos@school.test',
            'new_email' => 'maria.new@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertRedirect(route('account-settings.email.change', $changeRequest))
        ->assertSessionHasNoErrors();

    expect($guardianUser->fresh()->email)->toBe('maria.santos@school.test');

    $code = null;

    Notification::assertSentOnDemand(
        OtpCodeNotification::class,
        function (OtpCodeNotification $notification, array $channels, $notifiable) use (&$code): bool {
            $code = $notification->code;

            return $notifiable->routes['mail'] === 'maria.new@gmail.com';
        }
    );

    $this->actingAs($guardianUser)
        ->get(route('account-settings.email.change', $changeRequest))
        ->assertOk()
        ->assertSee('maria.new@gmail.com');

    $this->actingAs($guardianUser)
        ->post(route('account-settings.email.verify'), ['email_code' => $code])
        ->assertSessionHasNoErrors();

    expect($guardianUser->fresh()->email)->toBe('maria.new@gmail.com')
        ->and($changeRequest->fresh()->status)->toBe('verified')
        ->and($changeRequest->fresh()->verified_at)->not->toBeNull()
        ->and($guardian->fresh()->email)->toBe('maria.new@gmail.com');
});

it('prevents another account from opening the email change form', function () {
    [, , $studentUser, , $guardianUser] = emailChangeFixture();

    $changeRequest = pendingEmailChangeFor($guardianUser, 'maria.new@gmail.com');

    $this->actingAs($studentUser)
        ->get(route('account-settings.email.change', $changeRequest))
        ->assertForbidden();
});

it('shows a reset gmail action and the requested gmail in the users table', function () {
    [$admin, , $studentUser] = emailChangeFixture();

    pendingEmailChangeFor($studentUser, 'zenith.new@gmail.com');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'students']))
        ->assertOk()
        ->assertSee('Reset Gmail')
        ->assertSee('Requested:')
        ->assertSee('zenith.new@gmail.com');
});

it('lets an admin reset a gmail from the users table and cancels the pending request', function () {
    Notification::fake();

    [$admin, , $studentUser] = emailChangeFixture();

    $changeRequest = pendingEmailChangeFor($studentUser, 'zenith.new@gmail.com');

    $this->actingAs($admin)
        ->patch(route('admin.users.reset-email', $studentUser), [
            'email' => 'zenith.reset@gmail.com',
        ])
        ->assertSessionHasNoErrors();

    expect($studentUser->fresh()->email)->toBe('zenith.reset@gmail.com')
        ->and($studentUser->fresh()->email_verified_at)->toBeNull()
        ->and($changeRequest->fresh()->status)->toBe('cancelled')
        ->and($changeRequest->fresh()->cancelled_at)->not->toBeNull();

    Notification::assertSentTo($studentUser, OtpCodeNotification::class);
});

it('clears a pending gmail request when the admin resets to the current gmail', function () {
    Notification::fake();

    [$admin, , $studentUser] = emailChangeFixture();

    $changeRequest = pendingEmailChangeFor($studentUser, 'zenith.new@gmail.com');

    $this->actingAs($admin)
        ->patch(route('admin.users.reset-email', $studentUser), [
            'email' => 'zenith.santos@school.test',
        ])
        ->assertSessionHasNoErrors();

    expect($changeRequest->fresh()->status)->toBe('cancelled')
        ->and($studentUser->fresh()->email)->toBe('zenith.santos@school.test');

    Notification::assertNothingSent();
});

it('shows the new gmail form on the request page', function () {
    [, , $studentUser] = emailChangeFixture();

    $this->actingAs($studentUser)
        ->get(route('account-settings.email.request'))
        ->assertOk()
        ->assertSee('Request for email changing')
        ->assertSee('name="new_email"', false)
        ->assertSee('Send request');
});

it('shows the pending gmail request on account settings with a link to the change form', function () {
    [, , $studentUser] = emailChangeFixture();

    $changeRequest = pendingEmailChangeFor($studentUser, 'zenith.new@gmail.com');

    $this->actingAs($studentUser)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('Gmail change request')
        ->assertSee('zenith.new@gmail.com')
        ->assertSee(route('account-settings.email.change', $changeRequest), false)
        ->assertSee('Cancel request');
});

it('resends the verification code to the requested gmail when the code has expired', function () {
    Notification::fake();

    [, , $studentUser] = emailChangeFixture();

    pendingEmailChangeFor($studentUser, 'zenith.new@gmail.com');

    $this->actingAs($studentUser)
        ->post(route('account-settings.email.resend'))
        ->assertSessionHasNoErrors();

    Notification::assertSentOnDemand(
        OtpCodeNotification::class,
        fn (OtpCodeNotification $notification, array $channels, $notifiable): bool => $notifiable->routes['mail'] === 'zenith.new@gmail.com'
    );
});
