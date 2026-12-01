<?php

use App\Models\Announcement;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function newHighlightFixture(): array
{
    $section = Section::create([
        'name' => 'Grade 9 - Rizal',
        'grade_level' => 'Grade 9',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);
    $student = Student::create([
        'lrn' => '123456789951',
        'first_name' => 'NEW',
        'middle_name' => 'N',
        'last_name' => 'STUDENT',
        'section_id' => $section->id,
        'qr_code' => 'new-highlight-student-qr',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $parentUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $guardian = Guardian::create([
        'first_name' => 'NEW',
        'middle_name' => 'N',
        'last_name' => 'GUARDIAN',
        'phone_number' => '09171234951',
        'status' => 'active',
        'user_id' => $parentUser->id,
    ]);
    $guardian->students()->attach($student->id);

    return [$admin, $section, $studentUser, $student, $parentUser];
}

function publishedAnnouncement(int $authorId, array $attributes = []): Announcement
{
    return Announcement::create(array_merge([
        'title' => 'Fresh School Notice',
        'description' => 'This is a freshly published notice.',
        'section_id' => null,
        'author_id' => $authorId,
        'publish_date' => now()->toDateString(),
        'status' => 'published',
    ], $attributes));
}

it('shows the new highlight to the admin once and clears it after viewing the feed', function () {
    [$admin] = newHighlightFixture();
    $announcement = publishedAnnouncement($admin->id);

    $this->actingAs($admin)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertSee('data-announcement-new', false)
        ->assertSee('New');

    $this->assertDatabaseHas('announcement_user', [
        'announcement_id' => $announcement->id,
        'user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertDontSee('data-announcement-new', false);

    expect(DB::table('announcement_user')->where('announcement_id', $announcement->id)->count())->toBe(1);
});

it('clears the new highlight for students and guardians after they open their feed', function () {
    [$admin, $section, $studentUser, , $parentUser] = newHighlightFixture();
    publishedAnnouncement($admin->id, ['section_id' => $section->id]);

    $this->actingAs($studentUser)
        ->get(route('student.announcements'))
        ->assertOk()
        ->assertSee('data-announcement-new', false);

    $this->actingAs($studentUser)
        ->get(route('student.announcements'))
        ->assertOk()
        ->assertDontSee('data-announcement-new', false);

    $this->actingAs($parentUser)
        ->get(route('parent.announcements'))
        ->assertOk()
        ->assertSee('data-announcement-new', false);

    $this->actingAs($parentUser)
        ->get(route('parent.announcements'))
        ->assertOk()
        ->assertDontSee('data-announcement-new', false);
});

it('keeps the new highlight per user', function () {
    [$admin, , $studentUser] = newHighlightFixture();
    $announcement = publishedAnnouncement($admin->id);

    $this->actingAs($admin)->get(route('announcements.index'))->assertOk();

    $this->assertDatabaseHas('announcement_user', [
        'announcement_id' => $announcement->id,
        'user_id' => $admin->id,
    ]);

    $this->actingAs($studentUser)
        ->get(route('student.announcements'))
        ->assertOk()
        ->assertSee('data-announcement-new', false);
});

it('does not highlight announcements older than the new window', function () {
    [$admin] = newHighlightFixture();
    $announcement = publishedAnnouncement($admin->id);

    $announcement->forceFill(['created_at' => now()->subDays(Announcement::NEW_FOR_DAYS + 1)])->save();

    $this->actingAs($admin)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertDontSee('data-announcement-new', false);
});

it('never highlights draft announcements', function () {
    [$admin] = newHighlightFixture();
    publishedAnnouncement($admin->id, ['status' => 'draft']);

    $this->actingAs($admin)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertSee('Fresh School Notice')
        ->assertDontSee('data-announcement-new', false);
});

it('shows the new highlight to guests on the public announcements pages', function () {
    [$admin] = newHighlightFixture();
    publishedAnnouncement($admin->id);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-announcement-new', false);

    $this->get(route('public-announcements.index'))
        ->assertOk()
        ->assertSee('data-announcement-new', false);
});

it('records a seen announcement only once', function () {
    [$admin] = newHighlightFixture();
    $announcement = publishedAnnouncement($admin->id);

    Announcement::markSeenBy($admin, [$announcement->id, $announcement->id]);
    Announcement::markSeenBy($admin, [$announcement->id]);

    expect(DB::table('announcement_user')->where('announcement_id', $announcement->id)->count())->toBe(1);
});
