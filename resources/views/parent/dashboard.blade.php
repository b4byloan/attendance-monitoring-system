<x-simple-layout title="Guardian Dashboard" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-4">
            <x-ui.avatar :name="auth()->user()->name" size="lg" />
            <div>
                <p class="text-sm text-gray-500">Hello,</p>
                <h2 class="text-xl font-bold text-gray-900">{{ auth()->user()->name }}</h2>
            </div>
        </div>
        <x-ui.button href="{{ route('parent.link-student.index') }}" variant="secondary" size="sm">Link your account to a student</x-ui.button>
    </div>

    @if ($students->count() > 1)
        <div class="mb-6 flex gap-2 overflow-x-auto pb-1">
            @foreach ($students as $s)
                <div class="flex shrink-0 items-center overflow-hidden rounded-lg text-sm font-medium whitespace-nowrap {{ $s->id === $student->id ? 'bg-emerald-600 text-white' : 'bg-white border border-gray-300 text-gray-700' }}">
                    <a href="{{ route('parent.students.dashboard', $s) }}" class="flex items-center gap-2 px-3 py-2">
                        <x-ui.avatar :name="$s->full_name" :photo="$s->photo_path" size="xs" />
                        {{ $s->full_name }}
                    </a>
                    <a href="{{ route('parent.students.profile', $s) }}"
                       title="View {{ $s->full_name }}'s profile" aria-label="View {{ $s->full_name }}'s profile"
                       class="flex h-full items-center border-l px-2 py-2 transition {{ $s->id === $student->id ? 'border-emerald-500/60 hover:bg-emerald-700' : 'border-gray-200 hover:bg-gray-50' }}">
                        <x-ui.icon name="user" class="h-4 w-4" />
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    <x-ui.card class="mb-6">
        <div class="flex flex-wrap justify-between items-start gap-3 mb-4">
            <div class="flex items-center gap-4">
                <x-ui.avatar :name="$student->full_name" :photo="$student->photo_path" size="lg" />
                <div>
                    <h3 class="text-lg font-bold text-gray-900">{{ $student->full_name }}</h3>
                    <p class="mt-1 flex flex-wrap items-center gap-1">
                        <x-ui.badge color="blue">{{ $student->section->grade_level ?? '—' }}</x-ui.badge>
                        <x-ui.badge color="indigo">{{ $student->section->name ?? 'No section' }}</x-ui.badge>
                    </p>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <p class="text-sm text-gray-500">LRN: <span class="font-mono text-gray-700">{{ $student->lrn }}</span></p>
                        <x-ui.copy-button :value="$student->lrn" />
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($todayCheckIn && $todayCheckOut)
                    <x-ui.badge color="green">Checked Out</x-ui.badge>
                @elseif ($todayCheckIn)
                    <x-ui.badge color="blue">Checked In</x-ui.badge>
                @else
                    <x-ui.badge color="gray">Not Checked In Yet</x-ui.badge>
                @endif
                @if ($todayCheckIn?->is_late)
                    <x-ui.badge color="amber">
                        Late{{ $todayCheckIn->late_minutes ? ' (+'.$todayCheckIn->late_minutes.' min)' : '' }}
                    </x-ui.badge>
                @endif
                <a href="{{ route('parent.students.profile', $student) }}" class="inline-flex shrink-0 items-center gap-1 text-sm text-emerald-600 hover:underline">
                    View Profile <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>
        </div>

        <div class="mb-4">
            <x-ui.late-summary :student="$student" :count="$lateCount ?? null" :threshold="$lateThreshold ?? 3" />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase tracking-wide">Check-In Time</p>
                <p class="text-lg font-semibold text-gray-900 mt-1">
                    {{ $todayCheckIn ? $todayCheckIn->scanned_at->format('h:i A') : '—' }}
                </p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase tracking-wide">Check-Out Time</p>
                <p class="text-lg font-semibold text-gray-900 mt-1">
                    {{ $todayCheckOut ? $todayCheckOut->scanned_at->format('h:i A') : '—' }}
                </p>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card class="mb-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-semibold text-gray-900">Recent Attendance</h3>
            <a href="{{ route('parent.students.attendance', $student) }}" class="inline-flex items-center gap-1 text-sm text-emerald-600 hover:underline">Full history <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" /></a>
        </div>
        @forelse ($recent as $record)
            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-2 border-b border-gray-100 py-2.5 text-sm last:border-0">
                <span class="min-w-0 break-words">{{ $record->attendance_date->format('D, M j') }} — {{ $record->type === 'check_in' ? 'Check-In' : 'Check-Out' }}</span>
                <span class="whitespace-nowrap tabular-nums text-gray-500">{{ $record->scanned_at->format('h:i A') }}</span>
            </div>
        @empty
            <x-ui.empty-state message="No attendance recorded yet." />
        @endforelse
    </x-ui.card>


    <section class="mb-6">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-gray-900">Announcements</h3>
                <p class="text-sm text-gray-500">Updates from the school and your student's section.</p>
            </div>
            <a href="{{ route('parent.announcements') }}" class="inline-flex shrink-0 items-center gap-1 text-sm text-emerald-600 hover:underline">
                View all <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
            </a>
        </div>

        @if ($announcements->isEmpty())
            <x-ui.card>
                <x-ui.empty-state message="No announcements right now." />
            </x-ui.card>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($announcements as $announcement)
                    <x-ui.announcement-card :announcement="$announcement" />
                @endforeach
            </div>
        @endif
    </section>

</x-simple-layout>
