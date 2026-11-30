<?php

use App\Casts\HourMinute;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function settingsSavePayload(array $overrides = []): array
{
    return array_merge([
        'school_name' => 'Eugenio Cabezas National Highschool',
        'school_address' => 'Brgy Cabezas',
        'principal_name' => 'Principal',
        'school_contact_number' => '09547482312',
        'school_email' => 'school@example.com',
        'academic_year_start' => 2026,
        'academic_year_end' => 2027,
        'timezone' => 'Asia/Manila',
        'school_start_time' => '',
        'school_end_time' => '',
        'checkin_start_time' => '',
        'checkin_cutoff_time' => '',
        'checkout_start_time' => '',
        'checkout_cutoff_time' => '',
        'late_threshold_minutes' => '',
        'qr_format' => 'png',
        'qr_default_size' => 400,
        'late_flag_threshold' => 3,
        'sms_provider' => 'semaphore',
        'sms_sender_name' => '',
        'sms_enabled' => '1',
        '_method' => 'PUT',
    ], $overrides);
}

function settingsSaveAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

it('saves unchanged settings even when the stored times include seconds', function () {
    $admin = settingsSaveAdmin();
    $settings = Setting::current();

    DB::table('settings')->where('id', $settings->id)->update([
        'checkin_start_time' => '08:00:00',
        'checkin_cutoff_time' => '09:00:00',
        'checkout_start_time' => '17:00:00',
        'checkout_cutoff_time' => '19:00:00',
    ]);

    // Browsers submit the value they were given, including seconds.
    $this->actingAs($admin)
        ->from(route('admin.settings.edit'))
        ->post(route('admin.settings.update'), settingsSavePayload([
            'checkin_start_time' => '08:00:00',
            'checkin_cutoff_time' => '09:00:00',
            'checkout_start_time' => '17:00:00',
            'checkout_cutoff_time' => '19:00:00',
        ]))
        ->assertRedirect(route('admin.settings.edit'))
        ->assertSessionHasNoErrors();

    $fresh = $settings->fresh();

    expect($fresh->checkin_start_time)->toBe('08:00')
        ->and($fresh->checkin_cutoff_time)->toBe('09:00')
        ->and($fresh->checkout_start_time)->toBe('17:00')
        ->and($fresh->checkout_cutoff_time)->toBe('19:00');
});

it('accepts empty optional time fields without errors', function () {
    $admin = settingsSaveAdmin();
    $settings = Setting::current();

    $this->actingAs($admin)
        ->from(route('admin.settings.edit'))
        ->post(route('admin.settings.update'), settingsSavePayload())
        ->assertRedirect(route('admin.settings.edit'))
        ->assertSessionHasNoErrors();

    $fresh = $settings->fresh();

    expect($fresh->school_start_time)->toBeNull()
        ->and($fresh->checkin_start_time)->toBeNull()
        ->and($fresh->checkout_cutoff_time)->toBeNull();
});

it('still rejects malformed time values', function () {
    $admin = settingsSaveAdmin();

    $this->actingAs($admin)
        ->post(route('admin.settings.update'), settingsSavePayload([
            'checkin_start_time' => '8:5',
        ]))
        ->assertSessionHasErrors('checkin_start_time');
});

it('renders stored times without seconds in the settings form', function () {
    $admin = settingsSaveAdmin();
    $settings = Setting::current();

    DB::table('settings')->where('id', $settings->id)->update([
        'checkin_start_time' => '08:00:00',
        'checkout_cutoff_time' => '19:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertSee('value="08:00"', false)
        ->assertSee('value="19:00"', false)
        ->assertDontSee('value="08:00:00"', false)
        ->assertDontSee('value="19:00:00"', false);
});

it('normalises time values through the hour-minute cast', function () {
    expect(HourMinute::normalize('08:00:00'))->toBe('08:00')
        ->and(HourMinute::normalize('8:05'))->toBe('08:05')
        ->and(HourMinute::normalize('17:45:30.500'))->toBe('17:45')
        ->and(HourMinute::normalize(' 07:15 '))->toBe('07:15')
        ->and(HourMinute::normalize('not-a-time'))->toBe('not-a-time');
});
