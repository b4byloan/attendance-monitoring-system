<?php

use App\Models\Announcement;
use App\Models\User;

it('shows active school announcements and hides expired announcements', function () {
    Announcement::withoutEvents(fn () => Announcement::create([
        'title' => 'Active school announcement',
        'description' => 'This announcement remains visible.',
        'section_id' => null,
        'publish_date' => now()->subDay()->toDateString(),
        'expiration_date' => now()->toDateString(),
        'status' => 'published',
        'is_pinned' => false,
    ]));

    Announcement::withoutEvents(fn () => Announcement::create([
        'title' => 'Expired school announcement',
        'description' => 'This announcement should not be visible.',
        'section_id' => null,
        'publish_date' => now()->subDays(3)->toDateString(),
        'expiration_date' => now()->subDay()->toDateString(),
        'status' => 'published',
        'is_pinned' => false,
    ]));

    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('Active school announcement');
    $response->assertDontSee('Expired school announcement');
    $response->assertDontSee('page-loader');
    $response->assertDontSee('animate-spin');
});

it('limits homepage announcements while keeping all announcements on the public page', function () {
    foreach (range(1, 4) as $index) {
        Announcement::withoutEvents(fn () => Announcement::create([
            'title' => "Homepage announcement {$index}",
            'description' => "Announcement details {$index}.",
            'section_id' => null,
            'publish_date' => now()->subDays(5 - $index)->toDateString(),
            'status' => 'published',
            'is_pinned' => false,
        ]));
    }

    $this->get('/')
        ->assertOk()
        ->assertSee('Homepage announcement 2')
        ->assertSee('Homepage announcement 3')
        ->assertSee('Homepage announcement 4')
        ->assertDontSee('Homepage announcement 1');

    $this->get(route('public-announcements.index'))
        ->assertOk()
        ->assertSee('Homepage announcement 1')
        ->assertSee('Homepage announcement 4');
});

it('shows all active announcements on the public announcements page', function () {
    Announcement::withoutEvents(fn () => Announcement::create([
        'title' => 'Public announcements page',
        'description' => 'The complete public announcement content.',
        'section_id' => null,
        'publish_date' => now()->subDay()->toDateString(),
        'expiration_date' => now()->toDateString(),
        'status' => 'published',
        'is_pinned' => false,
    ]));

    $this->get(route('public-announcements.index'))
        ->assertOk()
        ->assertSee('Public announcements page')
        ->assertSee('The complete public announcement content.');

    Announcement::withoutEvents(fn () => Announcement::create([
        'title' => 'Expired details announcement',
        'description' => 'This should be unavailable.',
        'section_id' => null,
        'publish_date' => now()->subDays(3)->toDateString(),
        'expiration_date' => now()->subDay()->toDateString(),
        'status' => 'published',
        'is_pinned' => false,
    ]));

    $this->get(route('public-announcements.index'))
        ->assertDontSee('Expired details announcement')
        ->assertDontSee('This should be unavailable.');
});

it('redirects an authenticated user to the dashboard assigned to their role', function (string $role, string $dashboardRoute) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get('/login')
        ->assertRedirect(route($dashboardRoute));
})->with([
    'admin' => ['admin', 'admin.dashboard'],
    'sub-admin' => ['sub_admin', 'sub-admin.dashboard'],
    'teacher' => ['teacher', 'sub-admin.dashboard'],
    'parent' => ['parent', 'parent.dashboard'],
    'guard' => ['guard', 'guard.dashboard'],
    'student' => ['student', 'student.dashboard'],
]);
