<x-layout
    title="Admin Dashboard"
    :unread-count="$unreadCount ?? 0"
    :recent-notifications="$recentNotifications ?? collect()"
>

    <div class="mb-6 flex items-center gap-4">
        <x-ui.avatar :name="auth()->user()->name" size="lg" />
        <div>
            <p class="text-sm text-gray-500">Welcome back,</p>
            <h2 class="text-xl font-bold text-gray-900">{{ auth()->user()->name }}</h2>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
        <x-ui.card tone="indigo" class="transition hover:shadow-lg hover:scale-105">
            <div class="flex items-start justify-between gap-3 ">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wide text-white-500 font-bold sm:text-sm">Total Students</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $totalStudents }}</p>
                    <p class="mt-1 text-xs text-white-400 font-semibold">{{ $activeStudents }} active</p>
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
                    <p class="mt-1 text-2xl font-bold text-green-700 sm:text-3xl">{{ $presentToday }}</p>
                    <p class="mt-1 text-xs text-white-400 font-semibold">{{ $presentRate }}% of active students</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-green-600">
                    <x-ui.icon name="circle-check" class="h-7 w-7" />
                </span>
            </div>
        </x-ui.card>

        <x-ui.card tone="red" class="transition hover:shadow-lg hover:scale-105">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wide text-white-500 font-bold sm:text-sm">Absent Today</p>
                    <p class="mt-1 text-2xl font-bold text-red-700 sm:text-3xl">{{ $absentToday }}</p>
                    <p class="mt-1 text-xs text-white-400 font-semibold">No check-in yet today</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-red-600">
                    <x-ui.icon name="alert-triangle" class="h-7 w-7" />
                </span>
            </div>
        </x-ui.card>

        <x-ui.card tone="emerald" class="transition hover:shadow-lg hover:scale-105">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wide text-white-500 font-bold sm:text-sm">Total Sections</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $totalSections }}</p>
                    <p class="mt-1 text-xs text-white-400 font-semibold">Across all grade levels</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-emerald-600">
                    <x-ui.icon name="layers" class="h-7 w-7" />
                </span>
            </div>
        </x-ui.card>

        <x-ui.card tone="purple" class="transition hover:shadow-lg hover:scale-105">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wide text-white-500 font-bold sm:text-sm">Total Parents</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $totalParents }}</p>
                    <p class="mt-1 text-xs text-white-400 font-semibold">Guardian records</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-purple-600">
                    <x-ui.icon name="users" class="h-7 w-7" />
                </span>
            </div>
        </x-ui.card>

        <x-ui.card tone="amber" class="transition hover:shadow-lg hover:scale-105">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wide text-white-500 font-bold sm:text-sm">Attendance Events Today</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $totalAttendanceToday }}</p>
                    <p class="mt-1 text-xs text-white-400 font-semibold">Check-ins and check-outs</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-amber-600">
                    <x-ui.icon name="clipboard-check" class="h-7 w-7" />
                </span>
            </div>
        </x-ui.card>
    </div>

    <x-ui.notice type="warning">
        "Absent Today" counts active students without a gate check-in today — it can't yet tell a real absence
        from a non-school day, since there's no school calendar in the system.
    </x-ui.notice>

    <x-ui.card :padded="false" class="mb-6 overflow-hidden border-t-4 border-t-emerald-700">
        <x-slot:header>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-emerald-50 px-5 py-3">
                <div class="flex min-w-0 items-center gap-2 ">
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
            @if (($latestAnnouncements ?? collect())->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($latestAnnouncements as $announcement)
                        <article class="flex h-full min-w-0 flex-col overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm transition hover:shadow-lg hover:scale-105">
                            @if ($announcement->image_path)
                                <img src="{{ asset('storage/' . $announcement->image_path) }}"
                                     alt=""
                                     class="aspect-[16/9] w-full object-cover">
                            @endif

                            <div class="flex flex-1 flex-col gap-3 p-4">
                                <div class="flex items-start gap-3">
                                    <span @class([
                                        'flex h-9 w-9 shrink-0 items-center justify-center rounded-full',
                                        'bg-amber-100 text-amber-700' => $announcement->is_pinned,
                                        'bg-emerald-100 text-emerald-700' => ! $announcement->is_pinned,
                                    ])>
                                        <x-ui.icon name="megaphone" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <h4 class="break-words text-sm font-bold text-gray-900">{{ $announcement->title }}</h4>
                                        <p class="mt-1 text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                                            {{ $announcement->isSchoolWide() ? 'School-wide' : ($announcement->section->name ?? 'Section') }}
                                            &middot; {{ $announcement->publish_date->format('M j, Y') }}
                                        </p>
                                    </div>
                                </div>

                                <p class="line-clamp-3 whitespace-pre-line text-sm leading-6 text-gray-600">{{ $announcement->description }}</p>

                                <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-1">
                                    @if ($announcement->is_pinned)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-amber-800">
                                            <x-ui.icon name="pin" class="h-3 w-3" /> Pinned
                                        </span>
                                    @else
                                        <span></span>
                                    @endif
                                    <button>
                                        <a href="{{ route('announcements.index') }}" class="text-xs font-semibold   text-emerald-700 hover:underline">
                                            Read more
                                        </a>
                                    </button>
                                    
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state message="No announcements yet." />
            @endif
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card :padded="false" class="overflow-hidden">
            <x-slot:header>
                <div class="flex items-center gap-2 border-t-4 border-t-emerald-700 bg-emerald-50 px-5 py-3">
                    <x-ui.icon name="bar-chart" class="h-4 w-4 shrink-0 text-emerald-700" />
                    <h3 class="text-sm font-semibold text-emerald-900">Daily Attendance (Last 7 Days)</h3>
                </div>
            </x-slot:header>
            <div class="p-5">
                <div class="relative h-64 sm:h-72">
                    <canvas id="dailyChart" role="img" aria-label="Check-ins recorded on each of the last seven days"></canvas>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card :padded="false" class="overflow-hidden">
            <x-slot:header>
                <div class="flex items-center gap-2 border-t-4 border-t-emerald-700 bg-emerald-50 px-5 py-3">
                    <x-ui.icon name="bar-chart" class="h-4 w-4 shrink-0 text-emerald-700" />
                    <h3 class="text-sm font-semibold text-emerald-900">Monthly Attendance (Last 6 Months)</h3>
                </div>
            </x-slot:header>
            <div class="p-5">
                <div class="relative h-64 sm:h-72">
                    <canvas id="monthlyChart" role="img" aria-label="Check-ins recorded in each of the last six months"></canvas>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card :padded="false" class="overflow-hidden">
            <x-slot:header>
                <div class="flex items-center gap-2 border-t-4 border-t-emerald-700 bg-emerald-50 px-5 py-3">
                    <x-ui.icon name="layers" class="h-4 w-4 shrink-0 text-emerald-700" />
                    <h3 class="text-sm font-semibold text-emerald-900">Today's Attendance by Grade Level</h3>
                </div>
            </x-slot:header>
            <div class="p-5">
                @if ($byGradeLevel->isEmpty())
                    <x-ui.empty-state message="No check-ins recorded today yet." />
                @else
                    <div class="relative h-64 sm:h-72">
                        <canvas id="gradeLevelChart" role="img" aria-label="Share of today's check-ins by grade level"></canvas>
                    </div>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card :padded="false" class="overflow-hidden">
            <x-slot:header>
                <div class="flex items-center gap-2 border-t-4 border-t-emerald-700 bg-emerald-50 px-5 py-3">
                    <x-ui.icon name="users" class="h-4 w-4 shrink-0 text-emerald-700" />
                    <h3 class="text-sm font-semibold text-emerald-900">Today's Attendance by Section</h3>
                </div>
            </x-slot:header>
            <div class="p-5">
                @if ($bySection->isEmpty())
                    <x-ui.empty-state message="No check-ins recorded today yet." />
                @else
                    <div class="relative h-64 sm:h-72">
                        <canvas id="sectionChart" role="img" aria-label="Share of today's check-ins by section"></canvas>
                    </div>
                @endif
            </div>
        </x-ui.card>
    </div>

    <p data-chart-fallback class="hidden mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        The chart library could not be loaded, so the graphs are hidden. Reload the page to try again.
    </p>

    <script src="{{ asset('vendor/chart.js/chart.umd.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const byId = (id) => document.getElementById(id);

            if (typeof Chart === 'undefined') {
                document.querySelectorAll('[data-chart-fallback]').forEach((element) => element.classList.remove('hidden'));
                return;
            }

            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = '#4b5563';

            const countAxis = { beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.25)' }, ticks: { precision: 0 } };
            const baseOptions = { responsive: true, maintainAspectRatio: false };
            const legendOptions = { position: 'bottom', labels: { boxWidth: 12, padding: 14 } };
            const pieColors = ['#4f46e5', '#6366f1', '#818cf8', '#a5b4fc', '#c7d2fe', '#4338ca', '#3730a3', '#312e81', '#1e1b4b', '#e0e7ff'];

            const dailyCanvas = byId('dailyChart');
            if (dailyCanvas) {
                new Chart(dailyCanvas, {
                    type: 'line',
                    data: {
                        labels: @json($dailyLabels),
                        datasets: [{
                            label: 'Check-ins',
                            data: @json($dailyData),
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.1)',
                            tension: 0.3,
                            fill: true,
                        }],
                    },
                    options: {
                        ...baseOptions,
                        scales: { y: countAxis, x: { grid: { display: false } } },
                    },
                });
            }

            const monthlyCanvas = byId('monthlyChart');
            if (monthlyCanvas) {
                new Chart(monthlyCanvas, {
                    type: 'bar',
                    data: {
                        labels: @json($monthlyLabels),
                        datasets: [{
                            label: 'Check-ins',
                            data: @json($monthlyData),
                            backgroundColor: '#4f46e5',
                            borderRadius: 4,
                        }],
                    },
                    options: {
                        ...baseOptions,
                        scales: { y: countAxis, x: { grid: { display: false } } },
                    },
                });
            }

            const gradeLevelCanvas = byId('gradeLevelChart');
            if (gradeLevelCanvas) {
                new Chart(gradeLevelCanvas, {
                    type: 'pie',
                    data: {
                        labels: @json($byGradeLevel->keys()),
                        datasets: [{
                            data: @json($byGradeLevel->values()),
                            backgroundColor: pieColors,
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        }],
                    },
                    options: { ...baseOptions, plugins: { legend: legendOptions } },
                });
            }

            const sectionCanvas = byId('sectionChart');
            if (sectionCanvas) {
                new Chart(sectionCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: @json($bySection->keys()),
                        datasets: [{
                            data: @json($bySection->values()),
                            backgroundColor: pieColors,
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        }],
                    },
                    options: { ...baseOptions, plugins: { legend: legendOptions } },
                });
            }
        });
    </script>

</x-layout>
