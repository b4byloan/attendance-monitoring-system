<?php

use App\Models\Announcement;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;

function announcementLayoutFixture(): array
{
    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);
    $student = Student::create([
        'lrn' => '123456789601',
        'first_name' => 'Image',
        'middle_name' => 'Layout',
        'last_name' => 'Student',
        'section_id' => $section->id,
        'qr_code' => 'announcement-image-qr',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $parentUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $guardian = Guardian::create([
        'first_name' => 'Guardian',
        'last_name' => 'Parent',
        'phone_number' => '09171234567',
        'status' => 'active',
        'user_id' => $parentUser->id,
    ]);
    $guardian->students()->attach($student->id);

    $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
    $teacher->sections()->attach($section->id);

    return compact('section', 'admin', 'studentUser', 'student', 'parentUser', 'guardian', 'teacher');
}

function announcementLayoutNotice(int $index, int $authorId, ?int $sectionId = null): Announcement
{
    return Announcement::create([
        'title' => 'Layout Notice '.$index,
        'description' => 'Body of layout notice '.$index,
        'image_path' => 'announcements/layout-'.$index.'.jpg',
        'section_id' => $sectionId,
        'author_id' => $authorId,
        'publish_date' => now()->toDateString(),
        'is_pinned' => false,
        'status' => 'published',
    ]);
}

it('shows compact thumbnails on the admin dashboard and keeps the widget limit', function () {
    $fixture = announcementLayoutFixture();

    foreach (range(1, 7) as $index) {
        announcementLayoutNotice($index, $fixture['admin']->id);
    }

    $html = $this->actingAs($fixture['admin'])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->getContent();

    expect(substr_count($html, 'data-announcement-image="thumb"'))->toBe(5)
        ->and(substr_count($html, 'data-announcement-image="full"'))->toBe(0)
        ->and($html)->not->toContain('aspect-[16/9]');
});

it('uses full width uncropped images on the view all announcements page', function () {
    $fixture = announcementLayoutFixture();
    announcementLayoutNotice(1, $fixture['admin']->id);

    $response = $this->actingAs($fixture['admin'])->get(route('announcements.index'))->assertOk();
    $html = $response->getContent();

    expect(substr_count($html, 'data-announcement-image="full"'))->toBe(1)
        ->and(substr_count($html, 'data-announcement-image="thumb"'))->toBe(0)
        ->and($html)->toContain('object-contain')
        ->and($html)->not->toContain('aspect-[16/9]');

    $response->assertSee('Search announcements by title')
        ->assertSee('Create Announcements')
        ->assertSee('Delete All');
});

it('shows thumbnails on the teacher dashboard', function () {
    $fixture = announcementLayoutFixture();
    announcementLayoutNotice(1, $fixture['admin']->id);

    $html = $this->actingAs($fixture['teacher'])
        ->get(route('sub-admin.dashboard'))
        ->assertOk()
        ->getContent();

    expect(substr_count($html, 'data-announcement-image="thumb"'))->toBe(1)
        ->and(substr_count($html, 'data-announcement-image="full"'))->toBe(0);
});

it('shows thumbnails on the student dashboard and full images on their announcement list', function () {
    $fixture = announcementLayoutFixture();
    announcementLayoutNotice(1, $fixture['admin']->id);

    $dashboard = $this->actingAs($fixture['studentUser'])->get(route('student.dashboard'))->assertOk();
    $list = $this->actingAs($fixture['studentUser'])->get(route('student.announcements'))->assertOk();

    expect(substr_count($dashboard->getContent(), 'data-announcement-image="thumb"'))->toBe(1)
        ->and(substr_count($dashboard->getContent(), 'data-announcement-image="full"'))->toBe(0)
        ->and(substr_count($list->getContent(), 'data-announcement-image="full"'))->toBe(1)
        ->and(substr_count($list->getContent(), 'data-announcement-image="thumb"'))->toBe(0);
});

it('limits the guardian dashboard widget and uses full images on the guardian announcement list', function () {
    $fixture = announcementLayoutFixture();

    foreach (range(1, 6) as $index) {
        announcementLayoutNotice($index, $fixture['admin']->id);
    }

    $dashboard = $this->actingAs($fixture['parentUser'])
        ->get(route('parent.students.dashboard', $fixture['student']))
        ->assertOk();
    $list = $this->actingAs($fixture['parentUser'])->get(route('parent.announcements'))->assertOk();

    expect(substr_count($dashboard->getContent(), 'data-announcement-image="thumb"'))->toBe(4)
        ->and(substr_count($dashboard->getContent(), 'data-announcement-image="full"'))->toBe(0)
        ->and(substr_count($list->getContent(), 'data-announcement-image="full"'))->toBe(6)
        ->and(substr_count($list->getContent(), 'data-announcement-image="thumb"'))->toBe(0);
});

it('uses thumbnails on the public homepage and full images on the public announcements page', function () {
    $fixture = announcementLayoutFixture();

    foreach (range(1, 5) as $index) {
        announcementLayoutNotice($index, $fixture['admin']->id);
    }

    $home = $this->get(route('home'))->assertOk();
    $list = $this->get(route('public-announcements.index'))->assertOk();

    expect(substr_count($home->getContent(), 'data-announcement-image="thumb"'))->toBe(3)
        ->and(substr_count($home->getContent(), 'data-announcement-image="full"'))->toBe(0)
        ->and(substr_count($list->getContent(), 'data-announcement-image="full"'))->toBe(5)
        ->and(substr_count($list->getContent(), 'data-announcement-image="thumb"'))->toBe(5);
});
