<?php

use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

function teacherPhotoFixture(): array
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

it('stores a teacher photo and shows the teacher details on the public teachers page', function () {
    Notification::fake();
    Storage::fake('public');

    [$admin, $section] = teacherPhotoFixture();

    $this->actingAs($admin)
        ->post(route('admin.users.store-account'), [
            'account_type' => 'teacher',
            'first_name' => 'Maria',
            'middle_name' => 'Santos',
            'last_name' => 'Reyes',
            'honorific' => 'Teacher',
            'email' => 'maria.reyes@example.test',
            'password' => 'Secret-password1!',
            'password_confirmation' => 'Secret-password1!',
            'section_ids' => [$section->id],
            'photo' => UploadedFile::fake()->image('maria.jpg'),
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'teachers']));

    $teacher = User::where('email', 'maria.reyes@example.test')->firstOrFail();

    expect($teacher->name)->toBe('Teacher Maria Santos Reyes')
        ->and($teacher->photo_path)->not->toBeNull()
        ->and($teacher->sections->pluck('id')->all())->toBe([$section->id]);

    Storage::disk('public')->assertExists($teacher->photo_path);

    $subject = Subject::create([
        'name' => 'Mathematics',
        'code' => 'MATH',
        'description' => 'Grade 9 mathematics',
        'status' => 'active',
    ]);
    $subject->teachers()->attach($teacher);

    $this->get(route('teachers'))
        ->assertOk()
        ->assertSee('Teacher Maria Santos Reyes')
        ->assertSee(asset('storage/'.$teacher->photo_path), false)
        ->assertSee('Mathematics')
        ->assertSee($section->name);
});

it('keeps the existing photo when a teacher is updated without a new upload', function () {
    Storage::fake('public');

    [$admin, $section] = teacherPhotoFixture();

    $teacher = User::factory()->create([
        'name' => 'Teacher Old Photo',
        'email' => 'old.photo@example.test',
        'role' => 'teacher',
        'is_active' => true,
        'photo_path' => 'teachers/existing.jpg',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $teacher), [
            'name' => 'Teacher New Name',
            'email' => $teacher->email,
            'role' => 'teacher',
            'section_ids' => [$section->id],
        ])
        ->assertRedirect(route('admin.users.index', ['tab' => 'teachers']));

    expect($teacher->fresh()->name)->toBe('Teacher New Name')
        ->and($teacher->fresh()->photo_path)->toBe('teachers/existing.jpg');
});

it('only lists active teachers on the public teachers page', function () {
    User::factory()->create(['name' => 'Teacher Active', 'role' => 'teacher', 'is_active' => true]);
    User::factory()->create(['name' => 'Teacher Inactive', 'role' => 'teacher', 'is_active' => false]);
    User::factory()->create(['name' => 'Plain Admin', 'role' => 'admin', 'is_active' => true]);

    $this->get(route('teachers'))
        ->assertOk()
        ->assertSee('Teacher Active')
        ->assertDontSee('Teacher Inactive')
        ->assertDontSee('Plain Admin');
});

it('lets a teacher change their own profile picture from account settings', function () {
    Storage::fake('public');

    $teacher = User::factory()->create([
        'name' => 'Teacher Self Service',
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $this->actingAs($teacher)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('Profile Picture')
        ->assertSee('name="photo"', false)
        ->assertSee(route('account-settings.photo.update'), false);

    $this->actingAs($teacher)
        ->post(route('account-settings.photo.update'), [
            'photo' => UploadedFile::fake()->image('selfie.jpg'),
        ])
        ->assertSessionHasNoErrors();

    $teacher->refresh();

    expect($teacher->photo_path)->not->toBeNull()
        ->and($teacher->photo_path)->toStartWith('teachers/');

    Storage::disk('public')->assertExists($teacher->photo_path);

    $this->actingAs($teacher)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee(asset('storage/'.$teacher->photo_path), false);
});

it('replaces the previous profile picture when a teacher uploads a new one', function () {
    Storage::fake('public');
    Storage::disk('public')->put('teachers/previous.jpg', 'old-photo');

    $teacher = User::factory()->create([
        'name' => 'Teacher Replacement',
        'role' => 'teacher',
        'is_active' => true,
        'photo_path' => 'teachers/previous.jpg',
    ]);

    $this->actingAs($teacher)
        ->post(route('account-settings.photo.update'), [
            'photo' => UploadedFile::fake()->image('replacement.png'),
        ])
        ->assertSessionHasNoErrors();

    $teacher->refresh();

    expect($teacher->photo_path)->not->toBe('teachers/previous.jpg');

    Storage::disk('public')->assertMissing('teachers/previous.jpg');
    Storage::disk('public')->assertExists($teacher->photo_path);
});

it('lets legacy sub-admin teacher accounts upload a profile picture', function () {
    Storage::fake('public');

    $teacher = User::factory()->create([
        'name' => 'Legacy Teacher',
        'role' => 'sub_admin',
        'is_active' => true,
    ]);

    $this->actingAs($teacher)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertSee('name="photo"', false);

    $this->actingAs($teacher)
        ->post(route('account-settings.photo.update'), [
            'photo' => UploadedFile::fake()->image('legacy.jpg'),
        ])
        ->assertSessionHasNoErrors();

    expect($teacher->fresh()->photo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($teacher->fresh()->photo_path);
});

it('does not offer or allow profile picture uploads to other roles', function (string $role) {
    Storage::fake('public');

    $user = User::factory()->create(['role' => $role, 'is_active' => true]);

    $this->actingAs($user)
        ->get(route('account-settings.edit'))
        ->assertOk()
        ->assertDontSee(route('account-settings.photo.update'), false)
        ->assertDontSee('name="photo"', false);

    $this->actingAs($user)
        ->post(route('account-settings.photo.update'), [
            'photo' => UploadedFile::fake()->image('blocked.jpg'),
        ])
        ->assertForbidden();

    expect($user->fresh()->photo_path)->toBeNull();
})->with(['admin', 'student', 'parent', 'guard']);

it('rejects a non-image profile picture from a teacher', function () {
    Storage::fake('public');

    $teacher = User::factory()->create([
        'name' => 'Teacher Bad Upload',
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $this->actingAs($teacher)
        ->post(route('account-settings.photo.update'), [
            'photo' => UploadedFile::fake()->create('notes.pdf', 120, 'application/pdf'),
        ])
        ->assertSessionHasErrors('photo');

    expect($teacher->fresh()->photo_path)->toBeNull();
    expect(Storage::disk('public')->allFiles('teachers'))->toBeEmpty();
});
