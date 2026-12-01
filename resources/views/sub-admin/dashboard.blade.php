<x-layout
    title="Teacher Dashboard"
    :unread-count="$unreadCount ?? 0"
    :recent-notifications="$recentNotifications ?? collect()"
>

    <div class="mb-6 flex items-center gap-4">
        <x-ui.avatar :name="auth()->user()->name" :photo="auth()->user()->photo_path" size="lg" />
        <div>
            <p class="text-sm text-gray-500">Welcome back,</p>
            <h2 class="text-xl font-bold text-gray-900">{{ auth()->user()->name }}</h2>
        </div>
    </div>

    @if ($sections->isEmpty())
        <x-ui.notice type="info">
            You haven't been assigned to any section yet — contact your admin to be linked to your advisory section.
        </x-ui.notice>
    @endif

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
        <x-ui.card tone="indigo" class="transition hover:shadow-lg hover:scale-105">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wide text-white-500 font-bold sm:text-sm">Total Students</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $totalStudents }}</p>
                    <p class="mt-1 text-xs text-white-400 font-semibold">Across your assigned sections</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-indigo-600">
                    <x-ui.icon name="graduation-cap" class="h-8 w-8" />
                </span>
            </div>
        </x-ui.card>

        <x-ui.card tone="green" class="transition hover:shadow-lg hover:scale-105">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wide text-white-500 font-bold sm:text-sm">Present Today</p>
                    <p class="mt-1 text-2xl font-bold text-green-700 sm:text-3xl">{{ $presentTodayCount }}</p>
                    <p class="mt-1 text-xs text-white-400 font-semibold">Check-ins from your sections</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-green-600">
                    <x-ui.icon name="circle-check" class="h-7 w-7" />
                </span>
            </div>
        </x-ui.card>

        <a href="{{ route('sub-admin.sections.index') }}" class="block">
            <x-ui.card tone="emerald" class="transition hover:shadow-lg hover:scale-105">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs uppercase tracking-wide text-white-500 font-bold sm:text-sm">My Sections</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $sections->count() }}</p>
                        <p class="mt-1 text-xs text-white-400 font-semibold">Advisory sections assigned to you</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-emerald-600">
                        <x-ui.icon name="layers" class="h-7 w-7" />
                    </span>
                </div>
            </x-ui.card>
        </a>
    </div>

    @if ($sections->isNotEmpty())
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-gray-900">My Sections</h2>
            <a href="{{ route('sub-admin.roster.index', ['tab' => 'sections']) }}" class="inline-flex items-center gap-1 text-sm font-medium text-emerald-700 hover:underline">
                Student List <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
            </a>
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-3">
            @foreach ($sections as $section)
                <x-ui.section-card :section="$section" />
            @endforeach
        </div>
    @endif

    <x-ui.card :padded="false" class="mb-6 overflow-hidden border-t-4 border-t-emerald-700">
        <x-slot:header>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-emerald-50 px-5 py-3">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <x-ui.icon name="megaphone" class="h-4 w-4" />
                    </span>
                    <h3 class="text-base font-semibold text-emerald-900">Latest Announcements</h3>
                </div>
                <a href="{{ route('announcements.index') }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-medium text-emerald-700 hover:underline">
                    View all <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>
        </x-slot:header>

        <div class="p-5">
            @if ($latestAnnouncements->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($latestAnnouncements as $announcement)
                        <x-ui.announcement-card :announcement="$announcement" />
                    @endforeach
                </div>
            @else
                <x-ui.empty-state message="No announcements yet." />
            @endif
        </div>
    </x-ui.card>

    <x-ui.card :padded="false" class="overflow-hidden border-t-4 border-t-emerald-700">
        <x-slot:header>
            <div class="flex items-center gap-2 border-b border-gray-200 bg-emerald-50 px-5 py-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <x-ui.icon name="clipboard-check" class="h-4 w-4" />
                </span>
                <h3 class="text-base font-semibold text-emerald-900">Recent Attendance Activity</h3>
            </div>
        </x-slot:header>

        <div class="p-5">
            @forelse ($recentActivity as $record)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 py-2.5 text-sm last:border-0 last:pb-0">
                    <span class="font-medium text-gray-900">{{ $record->student->full_name }} — {{ $record->type === 'check_in' ? 'Check-In' : 'Check-Out' }}</span>
                    <span class="text-xs text-gray-500">{{ $record->scanned_at->format('M j, h:i A') }}</span>
                </div>
            @empty
                <x-ui.empty-state message="No attendance activity yet." />
            @endforelse
        </div>
    </x-ui.card>

</x-layout>
