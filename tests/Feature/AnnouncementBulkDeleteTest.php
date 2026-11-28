<?php

use App\Models\Announcement;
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

it('prevents non-admins from deleting every announcement', function () {
    [, $teacher] = bulkAnnouncementFixture();

    $this->actingAs($teacher)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertDontSee('Delete All');

    $this->actingAs($teacher)
        ->delete(route('announcements.destroy-all'))
        ->assertForbidden();

    expect(Announcement::count())->toBe(3);
});
