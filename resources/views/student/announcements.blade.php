<x-simple-layout title="Announcements" :unread-count="$unreadCount ?? 0" :recent-notifications="$recentNotifications ?? collect()">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Announcements</h2>
            <p class="text-sm text-gray-500">Updates from the school and your section.</p>
        </div>
        <x-ui.back-button :href="route('student.dashboard')" label="Back to dashboard" />
    </div>

    @if ($announcements->isEmpty())
        <x-ui.card>
            <x-ui.empty-state message="No announcements right now. Check back soon." />
        </x-ui.card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($announcements as $announcement)
                <x-ui.announcement-card :announcement="$announcement" :preview="false" />
            @endforeach
        </div>

        <div class="mt-6">{{ $announcements->links() }}</div>
    @endif

</x-simple-layout>
