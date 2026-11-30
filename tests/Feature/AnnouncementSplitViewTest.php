<?php

use App\Models\Announcement;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;

function splitViewFixture(): array
{
    $section = Section::create([
        'name' => 'Grade 9 - Mabini',
        'grade_level' => 'Grade 9',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);
    $student = Student::create([
        'lrn' => '123456789701',
        'first_name' => 'Split',
        'middle_name' => 'View',
        'last_name' => 'Student',
        'section_id' => $section->id,
        'qr_code' => 'split-view-qr',
        'status' => 'active',
        'user_id' => $studentUser->id,
    ]);

    $parentUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $guardian = Guardian::create([
        'first_name' => 'Split',
        'last_name' => 'Parent',
        'phone_number' => '09171234567',
        'status' => 'active',
        'user_id' => $parentUser->id,
    ]);
    $guardian->students()->attach($student->id);

    return compact('section', 'admin', 'studentUser', 'student', 'parentUser', 'guardian');
}

function splitViewNotice(int $index, int $authorId, ?int $sectionId = null, bool $pinned = false): Announcement
{
    return Announcement::create([
        'title' => 'Split View Notice '.$index,
        'description' => 'Full body of split view notice '.$index.' with a closing sentence for the feed.',
        'image_path' => 'announcements/split-'.$index.'.jpg',
        'section_id' => $sectionId,
        'author_id' => $authorId,
        'publish_date' => now()->toDateString(),
        'is_pinned' => $pinned,
        'status' => 'published',
    ]);
}

it('renders the sticky split view on the public announcements page only', function () {
    $fixture = splitViewFixture();
    splitViewNotice(1, $fixture['admin']->id);
    splitViewNotice(2, $fixture['admin']->id, null, true);

    $response = $this->get(route('public-announcements.index'))->assertOk();
    $html = $response->getContent();

    $response->assertSee('lg:grid-cols-12', false)
        ->assertSee('items-start', false)
        ->assertSee('lg:col-span-4', false)
        ->assertSee('lg:col-span-8', false)
        ->assertSee('lg:sticky lg:top-20', false)
        ->assertSeeInOrder(['data-announcement-sidebar', 'data-announcement-feed'], false)
        ->assertSee('Search announcements by title')
        ->assertSee('data-announcement-filter="school"', false)
        ->assertSee('Newest first')
        ->assertSee('Full body of split view notice 1 with a closing sentence for the feed.')
        ->assertDontSee('Create Announcements')
        ->assertDontSee('Delete All');

    expect(substr_count($html, '<li data-announcement-row'))->toBe(2)
        ->and(substr_count($html, 'data-announcement-image="thumb"'))->toBe(2)
        ->and(substr_count($html, 'data-announcement-image="full"'))->toBe(2)
        ->and(substr_count($html, '<article id="announcement-'))->toBe(2);
});

it('keeps the admin announcements page in the standard search bar and card grid layout', function () {
    $fixture = splitViewFixture();
    splitViewNotice(1, $fixture['admin']->id);
    splitViewNotice(2, $fixture['admin']->id, $fixture['section']->id);

    $response = $this->actingAs($fixture['admin'])->get(route('announcements.index'))->assertOk();
    $html = $response->getContent();

    $response->assertSee('sticky top-0 z-20', false)
        ->assertSee('name="search"', false)
        ->assertSee('grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3', false)
        ->assertSee('Create Announcements')
        ->assertSee('Delete All')
        ->assertSee('Edit')
        ->assertSee('Pin')
        ->assertSee('data-announcement-image="full"', false)
        ->assertDontSee('data-announcement-sidebar', false)
        ->assertDontSee('data-announcement-filter', false)
        ->assertDontSee('lg:sticky lg:top-20', false);

    expect(substr_count($html, 'data-announcement-image="full"'))->toBe(2)
        ->and(substr_count($html, 'data-announcement-image="thumb"'))->toBe(0);
});

it('keeps the student and guardian announcement pages in the standard card grid layout', function () {
    $fixture = splitViewFixture();
    splitViewNotice(1, $fixture['admin']->id);

    $pages = [
        'student' => [$fixture['studentUser'], route('student.announcements')],
        'guardian' => [$fixture['parentUser'], route('parent.announcements')],
    ];

    foreach ($pages as $role => [$user, $url]) {
        $response = $this->actingAs($user)->get($url)->assertOk();
        $html = $response->getContent();

        $response->assertSee('grid gap-4 sm:grid-cols-2 xl:grid-cols-3', false)
            ->assertSee('Full body of split view notice 1 with a closing sentence for the feed.')
            ->assertDontSee('data-announcement-sidebar', false)
            ->assertDontSee('data-announcement-filter', false)
            ->assertDontSee('Create Announcements')
            ->assertDontSee('Delete All');

        expect(substr_count($html, 'data-announcement-image="full"'))
            ->toBe(1, $role.' should render the full image')
            ->and(substr_count($html, 'data-announcement-image="thumb"'))->toBe(0);
    }
});

it('filters the public announcement feed by title search', function () {
    $fixture = splitViewFixture();
    splitViewNotice(1, $fixture['admin']->id);

    Announcement::create([
        'title' => 'Budget Hearing Schedule',
        'description' => 'Budget hearing details for parents.',
        'section_id' => null,
        'author_id' => $fixture['admin']->id,
        'publish_date' => now()->toDateString(),
        'status' => 'published',
    ]);

    $response = $this->get(route('public-announcements.index', ['search' => 'Budget']))->assertOk();

    $response->assertSee('Budget Hearing Schedule')
        ->assertDontSee('Split View Notice 1')
        ->assertSee('Showing 1 announcement')
        ->assertSee('value="Budget"', false)
        ->assertSee('Clear');

    $this->get(route('public-announcements.index', ['search' => 'no-such-title']))
        ->assertOk()
        ->assertSee('No announcements match your search.');
});

it('keeps the public search term in the pagination links', function () {
    $fixture = splitViewFixture();

    foreach (range(1, 12) as $index) {
        Announcement::create([
            'title' => 'Budget Item '.$index,
            'description' => 'Budget body '.$index,
            'section_id' => null,
            'author_id' => $fixture['admin']->id,
            'publish_date' => now()->toDateString(),
            'status' => 'published',
        ]);
    }

    $this->get(route('public-announcements.index', ['search' => 'Budget']))
        ->assertOk()
        ->assertSee('search=Budget', false)
        ->assertSee('Showing 10 announcements');
});
