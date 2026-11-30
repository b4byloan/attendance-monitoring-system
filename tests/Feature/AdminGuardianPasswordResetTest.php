<?php

use App\Models\Guardian;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;

function guardianPasswordFixture(): array
{
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $guardianUser = User::factory()->create([
        'name' => 'Registered Guardian',
        'role' => 'parent',
        'email' => 'registered.guardian@example.com',
    ]);
    $guardian = Guardian::create([
        'first_name' => 'Registered',
        'last_name' => 'Guardian',
        'phone_number' => '09171234567',
        'email' => $guardianUser->email,
        'status' => 'active',
        'user_id' => $guardianUser->id,
    ]);

    return [$admin, $guardian, $guardianUser];
}

it('offers a reset password action for registered guardians', function () {
    [$admin, $guardian, $guardianUser] = guardianPasswordFixture();

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'guardians']))
        ->assertOk()
        ->assertSee('Reset password')
        ->assertSee('guardian-reset-password-modal-'.$guardian->id, false)
        ->assertSee(route('admin.guardians.reset-password', $guardian), false)
        ->assertSee($guardianUser->email);
});

it('emails a password reset link to the guardian account', function () {
    Notification::fake();

    [$admin, $guardian, $guardianUser] = guardianPasswordFixture();
    $indexUrl = route('admin.users.index', ['tab' => 'guardians']);

    $this->actingAs($admin)
        ->from($indexUrl)
        ->patch(route('admin.guardians.reset-password', $guardian))
        ->assertRedirect($indexUrl)
        ->assertSessionHas('success')
        ->assertSessionMissing('generated_password');

    Notification::assertSentTo($guardianUser, ResetPasswordNotification::class);
});

it('does not send a reset email when a guardian has no registered account', function () {
    Notification::fake();

    [$admin, $guardian] = guardianPasswordFixture();
    $guardian->user()->delete();

    $this->actingAs($admin)
        ->patch(route('admin.guardians.reset-password', $guardian))
        ->assertSessionHasErrors('password');

    Notification::assertNothingSent();
});
