<?php

use App\Models\Announcement;
use App\Models\Section;
use App\Models\User;

function bulkAnnouncementFixture(): array
{
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);

    foreach (range(1, 3) as $index) {
        Announcement::create([
            'title' => 'Bulk announcement '.$index,
            'description' => 'Body '.$index,
            'author_id' => $admin->id,
            'publish_date' => '2026-11-2'.$index,
            'status' => 'published',
        ]);
    }

    return [$admin, $teacher];
}

it('lets an admin delete every announcement from the announcements page', function () {
    [$admin] = bulkAnnouncementFixture();

    $this->actingAs($admin)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertSee('Delete All')
        ->assertSee('delete-all-announcements', false)
        ->assertSee('Yes, delete all');

    $this->actingAs($admin)
        ->delete(route('announcements.destroy-all'))
        ->assertRedirect(route('announcements.index'))
        ->assertSessionHas('success');

    expect(Announcement::count())->toBe(0);
});

it('lets a teacher delete only the announcements they created', function () {
    [$admin, $teacher] = bulkAnnouncementFixture();

    foreach (range(1, 2) as $index) {
        Announcement::create([
            'title' => 'Teacher announcement '.$index,
            'description' => 'Teacher body '.$index,
            'author_id' => $teacher->id,
            'publish_date' => '2026-11-25',
            'status' => 'published',
        ]);
    }

    $this->actingAs($teacher)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertSee('Delete All')
        ->assertSee('Delete all announcements you created?');

    $this->actingAs($teacher)
        ->delete(route('announcements.destroy-all'))
        ->assertRedirect(route('announcements.index'))
        ->assertSessionHas('success');

    expect(Announcement::where('author_id', $teacher->id)->count())->toBe(0)
        ->and(Announcement::where('author_id', $admin->id)->count())->toBe(3);
});

it('keeps the delete all control hidden when a teacher has no announcements of their own', function () {
    [, $teacher] = bulkAnnouncementFixture();

    $this->actingAs($teacher)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertDontSee('Delete All');
});

it('lets a teacher post one announcement to every section they handle', function () {
    [, $teacher] = bulkAnnouncementFixture();

    $sections = collect(['Grade 7 - Rizal', 'Grade 8 - Bonifacio'])->map(fn (string $name, int $index) => Section::create([
        'name' => $name,
        'grade_level' => 'Grade '.(7 + $index),
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]));

    $teacher->sections()->attach($sections->pluck('id'));

    $this->actingAs($teacher)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertSee('To All Handled Sections (2)');

    $this->actingAs($teacher)
        ->post(route('announcements.store'), [
            'title' => 'ALL SECTIONS NOTICE',
            'description' => 'Reaches every handled section.',
            'publish_date' => '2026-11-28',
            'status' => 'published',
            'section_id' => 'all',
        ])
        ->assertRedirect(route('announcements.index'))
        ->assertSessionHas('success');

    expect(Announcement::where('author_id', $teacher->id)->count())->toBe(2)
        ->and(Announcement::where('author_id', $teacher->id)->pluck('section_id')->sort()->values()->all())
        ->toBe($sections->pluck('id')->sort()->values()->all());
});

it('filters announcements by audience and grade level', function () {
    [, $teacher] = bulkAnnouncementFixture();

    $gradeNine = Section::create([
        'name' => 'Grade 9 - Mabini',
        'grade_level' => 'Grade 9',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    Announcement::create([
        'title' => 'SCHOOL WIDE NOTICE',
        'description' => 'Everyone sees this.',
        'author_id' => $teacher->id,
        'section_id' => null,
        'publish_date' => '2026-11-28',
        'status' => 'published',
    ]);

    Announcement::create([
        'title' => 'GRADE NINE NOTICE',
        'description' => 'Only grade nine.',
        'author_id' => $teacher->id,
        'section_id' => $gradeNine->id,
        'publish_date' => '2026-11-28',
        'status' => 'published',
    ]);

    $this->actingAs($teacher)
        ->get(route('announcements.index', ['audience' => 'school']))
        ->assertOk()
        ->assertSee('SCHOOL WIDE NOTICE')
        ->assertDontSee('GRADE NINE NOTICE');

    $this->actingAs($teacher)
        ->get(route('announcements.index', ['grade_level' => 'Grade 9']))
        ->assertOk()
        ->assertSee('GRADE NINE NOTICE')
        ->assertDontSee('SCHOOL WIDE NOTICE')
        ->assertSee('All grade levels');
});
