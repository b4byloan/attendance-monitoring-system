<?php

use App\Models\Setting;
use App\Models\User;
use App\Support\UploadEnvironment;
use App\Support\UploadErrorMessages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function settingsUploadPayload(): array
{
    return [
        'school_name' => 'Egan National Highschool',
        'academic_year_start' => 2026,
        'academic_year_end' => 2027,
        'timezone' => 'Asia/Manila',
        'qr_format' => 'png',
        'qr_default_size' => 400,
        'late_flag_threshold' => 3,
        'sms_provider' => 'semaphore',
        '_method' => 'PUT',
    ];
}

function settingsAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

it('stores an uploaded logo on the public disk and renders a request-aware url', function () {
    Storage::fake('public');

    $admin = settingsAdmin();
    $settingsUrl = route('admin.settings.edit');

    $this->actingAs($admin)
        ->from($settingsUrl)
        ->post(route('admin.settings.update'), array_merge(settingsUploadPayload(), [
            'logo' => UploadedFile::fake()->image('school-logo.png')->size(512),
        ]))
        ->assertRedirect($settingsUrl)
        ->assertSessionHasNoErrors();

    $path = Setting::current()->school_logo_path;

    expect($path)->toStartWith('logos/');
    Storage::disk('public')->assertExists($path);

    $this->actingAs($admin)
        ->from($settingsUrl)
        ->get($settingsUrl)
        ->assertOk()
        ->assertSee('src="'.asset('storage/'.$path).'"', false);
});

it('builds the logo url from the forwarded scheme and host instead of a hardcoded domain', function () {
    Storage::fake('public');

    $admin = settingsAdmin();
    $setting = Setting::current();
    $setting->update(['school_logo_path' => 'logos/forwarded-logo.jpg']);
    Storage::disk('public')->put('logos/forwarded-logo.jpg', 'image-bytes');

    $this->actingAs($admin)->withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'bagging-robotics-wise.ngrok-free.dev',
    ])->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertSee('src="https://bagging-robotics-wise.ngrok-free.dev/storage/logos/forwarded-logo.jpg"', false)
        ->assertDontSee('src="http://localhost/storage/logos/forwarded-logo.jpg"', false);
});

it('replaces the previous logo file when a new one is uploaded', function () {
    Storage::fake('public');

    $admin = settingsAdmin();
    $settingsUrl = route('admin.settings.edit');

    $this->actingAs($admin)->from($settingsUrl)->post(route('admin.settings.update'), array_merge(settingsUploadPayload(), [
        'logo' => UploadedFile::fake()->image('first-logo.png')->size(256),
    ]))->assertSessionHasNoErrors();

    $first = Setting::current()->school_logo_path;

    $this->actingAs($admin)->from($settingsUrl)->post(route('admin.settings.update'), array_merge(settingsUploadPayload(), [
        'logo' => UploadedFile::fake()->image('second-logo.png')->size(256),
    ]))->assertSessionHasNoErrors();

    $second = Setting::current()->school_logo_path;

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
});

it('saves settings without a new logo and keeps the existing one', function () {
    Storage::fake('public');

    $admin = settingsAdmin();
    $settingsUrl = route('admin.settings.edit');
    $setting = Setting::current();
    $setting->update(['school_name' => 'Original Name', 'school_logo_path' => 'logos/existing.png']);
    Storage::disk('public')->put('logos/existing.png', 'image-bytes');

    // The browser sends a multipart body with no file entry when nothing was
    // chosen; that must not be reported as a failed upload.
    $this->actingAs($admin)
        ->from($settingsUrl)
        ->followingRedirects()
        ->call('POST', route('admin.settings.update'), settingsUploadPayload(), [], [], [
            'CONTENT_TYPE' => 'multipart/form-data; boundary=----monitoring',
            'CONTENT_LENGTH' => 2048,
        ], '------monitoring--')
        ->assertOk()
        ->assertSee('Settings updated.')
        ->assertDontSee('The server did not receive the logo file', false)
        ->assertDontSee('data-validation-errors', false);

    expect($setting->fresh()->school_name)->toBe('Egan National Highschool')
        ->and($setting->fresh()->school_logo_path)->toBe('logos/existing.png');

    Storage::disk('public')->assertExists('logos/existing.png');
});

it('keeps upload validation errors visible on the settings page', function () {
    Storage::fake('public');

    $admin = settingsAdmin();
    $settingsUrl = route('admin.settings.edit');

    $this->actingAs($admin)
        ->from($settingsUrl)
        ->followingRedirects()
        ->post(route('admin.settings.update'), array_merge(settingsUploadPayload(), [
            'logo' => UploadedFile::fake()->create('notes.txt', 4, 'text/plain'),
        ]))
        ->assertOk()
        ->assertSee('data-validation-errors', false)
        ->assertSee('The logo must be a JPG, JPEG, PNG, GIF, BMP, or WebP image.');

    $payload = settingsUploadPayload();
    unset($payload['timezone']);

    $this->actingAs($admin)
        ->from($settingsUrl)
        ->followingRedirects()
        ->post(route('admin.settings.update'), $payload)
        ->assertOk()
        ->assertSee('Your settings were not saved.')
        ->assertSee('The timezone field is required.');
});

it('explains PHP upload error codes with actionable messages', function () {
    expect(UploadErrorMessages::for(UPLOAD_ERR_OK))->toBeNull()
        ->and(UploadErrorMessages::for(UPLOAD_ERR_NO_FILE))->toBeNull()
        ->and(UploadErrorMessages::for(UPLOAD_ERR_NO_TMP_DIR))->toContain('temporary file')
        ->and(UploadErrorMessages::for(UPLOAD_ERR_NO_TMP_DIR))->toContain('upload_tmp_dir')
        ->and(UploadErrorMessages::for(UPLOAD_ERR_CANT_WRITE))->toContain('writable')
        ->and(UploadErrorMessages::for(UPLOAD_ERR_INI_SIZE))->toContain('larger than the server accepts')
        ->and(UploadErrorMessages::for(UPLOAD_ERR_PARTIAL))->toContain('partially uploaded');
});

it('detects a server that cannot accept or serve uploads', function () {
    $problems = UploadEnvironment::problems(
        temporaryDirectory: storage_path('missing-tmp-'.uniqid()),
        publicDiskPath: storage_path('missing-public-'.uniqid()),
        storageLinkPath: public_path('missing-link-'.uniqid()),
    );

    expect($problems)->toHaveCount(3)
        ->and($problems[0])->toContain('temporary directory')
        ->and($problems[1])->toContain('cannot be saved')
        ->and($problems[2])->toContain('storage:link');

    expect(UploadEnvironment::hasProblems(
        temporaryDirectory: storage_path('missing-tmp-'.uniqid()),
    ))->toBeTrue();
});
