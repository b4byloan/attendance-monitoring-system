<x-simple-layout title="Student Profile" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Student Profile</h2>
            <p class="text-sm text-gray-500">Complete school record for {{ $student->full_name }}.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button href="{{ route('parent.students.attendance', $student) }}" variant="secondary" size="sm">Attendance history</x-ui.button>
            <x-ui.back-button :href="route('parent.students.dashboard', $student)" label="Back to dashboard" />
        </div>
    </div>

    @if ($students->count() > 1)
        <div class="mb-6 flex gap-2 overflow-x-auto pb-1">
            @foreach ($students as $s)
                <a href="{{ route('parent.students.profile', $s) }}"
                   class="flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium {{ $s->id === $student->id ? 'bg-emerald-600 text-white' : 'border border-gray-300 bg-white text-gray-700' }}">
                    <x-ui.avatar :name="$s->full_name" :photo="$s->photo_path" size="xs" />
                    {{ $s->full_name }}
                </a>
            @endforeach
        </div>
    @endif

    <x-ui.card class="mb-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-center gap-4">
                <x-ui.avatar :name="$student->full_name" :photo="$student->photo_path" size="lg" />
                <div>
                    <h3 class="text-xl font-bold text-gray-900">{{ $student->full_name }}</h3>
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
            <x-ui.badge color="{{ $student->status === 'active' ? 'green' : 'gray' }}">{{ ucfirst($student->status) }}</x-ui.badge>
        </div>

        <div class="mt-4 border-t border-gray-100 pt-4">
            <x-ui.late-summary :student="$student" :count="$lateCount ?? null" :threshold="$lateThreshold ?? 3" />
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card title="Personal Information">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">LRN</dt><dd class="font-mono font-medium">{{ $student->lrn }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">First Name</dt><dd class="font-medium">{{ $student->first_name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Middle Name</dt><dd class="font-medium"><x-ui.optional-value :value="$student->middle_name" /></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Last Name</dt><dd class="font-medium">{{ $student->last_name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Suffix</dt><dd class="font-medium"><x-ui.optional-value :value="$student->suffix" /></dd></div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Registered Email</dt>
                    <dd class="flex flex-wrap items-center justify-end gap-2 font-medium">
                        {{ $student->user->email ?? 'Not registered yet' }}
                        @if ($student->user?->email)
                            <x-ui.copy-button :value="$student->user->email" what="email" :icon-only="true" />
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Account Status</dt><dd class="font-medium">{{ ucfirst($student->status) }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Academic Information">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Grade Level</dt><dd class="font-medium"><x-ui.badge color="blue"><x-ui.optional-value :value="$student->section->grade_level ?? null" /></x-ui.badge></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Section</dt><dd class="font-medium"><x-ui.badge color="indigo"><x-ui.optional-value :value="$student->section->name ?? null" /></x-ui.badge></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">School Year</dt><dd class="font-medium"><x-ui.optional-value :value="$student->section->school_year ?? null" /></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Current Teacher</dt><dd class="font-medium"><x-ui.optional-value :value="$student->section->adviser->name ?? null" /></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Days Present</dt><dd class="font-medium">{{ $totalPresentDays }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Late Check-Ins</dt><dd class="font-medium">{{ $student->late_count }}</dd></div>
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card title="Guardians" class="mt-6">
        <div class="space-y-4">
            @forelse ($student->guardians as $guardian)
                <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-gray-900">{{ $guardian->full_name }}</p>
                        <x-ui.badge color="purple">{{ $guardian->relationship_to_student ?: 'Guardian' }}</x-ui.badge>
                    </div>
                    <div class="mt-2 grid gap-1 text-gray-600 sm:grid-cols-2">
                        <p>Mobile: <span class="font-medium text-gray-800"><x-ui.optional-value :value="$guardian->phone_number" /></span></p>
                        <p>Email: <span class="font-medium text-gray-800"><x-ui.optional-value :value="$guardian->email" /></span></p>
                        <p class="sm:col-span-2">Address: <span class="font-medium text-gray-800"><x-ui.optional-value :value="$guardian->address" /></span></p>
                    </div>
                </div>
            @empty
                <x-ui.empty-state message="No guardians are linked to this student yet." />
            @endforelse
        </div>
    </x-ui.card>

</x-simple-layout>
