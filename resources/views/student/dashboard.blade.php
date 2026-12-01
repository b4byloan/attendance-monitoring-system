<x-simple-layout title="Student Dashboard" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <div class="flex items-center gap-4 mb-6">
        <x-ui.avatar :name="$student->full_name" :photo="$student->photo_path" size="lg" />
        <div>
            <h2 class="text-xl font-bold text-gray-900">{{ $student->full_name }}</h2>
            <div class="mt-1 flex flex-wrap items-center gap-2">
                <p class="text-sm text-gray-500">LRN: <span class="font-mono text-gray-700">{{ $student->lrn }}</span></p>
                <x-ui.copy-button :value="$student->lrn" />
            </div>
        </div>
    </div>

    <div class="mb-6">
        <x-ui.late-summary :student="$student" :count="$lateCount ?? null" :threshold="$lateThreshold ?? 3" />
    </div>

    <x-ui.card class="mb-6">
        <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
            <div><dt class="text-gray-500 text-xs uppercase">Grade Level</dt><dd class="mt-0.5"><x-ui.badge color="blue">{{ $student->section->grade_level ?? '—' }}</x-ui.badge></dd></div>
            <div><dt class="text-gray-500 text-xs uppercase">Section</dt><dd class="mt-0.5"><x-ui.badge color="indigo">{{ $student->section->name ?? '—' }}</x-ui.badge></dd></div>
            <div><dt class="text-gray-500 text-xs uppercase">Adviser</dt><dd class="font-medium mt-0.5">{{ $student->section->adviser->name ?? '—' }}</dd></div>
            <div>
                <dt class="text-gray-500 text-xs uppercase">Your QR</dt>
                <dd class="font-medium mt-0.5">
                    <button type="button" onclick="document.getElementById('student-qr-dialog').showModal()" class="text-emerald-600 hover:underline">View</button>
                </dd>
            </div>
        </dl>
    </x-ui.card>

    <x-ui.card class="mb-6">
        <p class="text-xs text-gray-500 uppercase tracking-wide mb-2">Today</p>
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
        <div class="grid grid-cols-2 gap-4 mt-4">
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">Check-In</p>
                <p class="text-lg font-semibold mt-1">{{ $todayCheckIn ? $todayCheckIn->scanned_at->format('h:i A') : '—' }}</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">Check-Out</p>
                <p class="text-lg font-semibold mt-1">{{ $todayCheckOut ? $todayCheckOut->scanned_at->format('h:i A') : '—' }}</p>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card class="mb-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-semibold text-gray-900">Recent Attendance</h3>
            <a href="{{ route('student.attendance') }}" class="inline-flex items-center gap-1 text-sm text-emerald-600 hover:underline">Full history <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" /></a>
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
                <p class="text-sm text-gray-500">Updates from the school and your section.</p>
            </div>
            <a href="{{ route('student.announcements') }}" class="inline-flex shrink-0 items-center gap-1 text-sm text-emerald-600 hover:underline">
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

    @if ($pendingLinkRequests > 0)
        <div class="text-sm">
            <a href="{{ route('notifications.index') }}" class="text-emerald-600 hover:underline">
                You have {{ $pendingLinkRequests }} guardian link request{{ $pendingLinkRequests === 1 ? '' : 's' }} waiting in your notifications.
            </a>
        </div>
    @endif

    <dialog id="student-qr-dialog" class="w-full max-w-sm rounded-xl p-0 shadow-xl backdrop:bg-black/40">
        <div class="p-6 text-center">
            <h3 class="text-lg font-bold text-gray-900">{{ $student->full_name }}</h3>
            <p class="mt-1 text-sm text-gray-500">LRN: {{ $student->lrn }}</p>
            <img src="{{ $qrDataUri }}" alt="QR code for {{ $student->full_name }}" class="mx-auto my-5 w-full max-w-[260px]">
            <div class="flex justify-center gap-2">
                <x-ui.button href="{{ route('student.qr-code.download') }}">
                    <x-ui.icon name="download" class="h-4 w-4" /> Download QR
                </x-ui.button>
                <x-ui.button type="button" variant="secondary" onclick="document.getElementById('student-qr-dialog').close()">Close</x-ui.button>
            </div>
        </div>
    </dialog>

</x-simple-layout>