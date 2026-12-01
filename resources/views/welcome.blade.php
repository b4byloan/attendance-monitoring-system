<x-public-layout title="Home" :school-settings="$schoolSettings" active="home">

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-emerald-950 bg-cover bg-center"
             style="background-image: url('{{ asset('images/auth/campus.jpg') }}');">
        <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/95 via-emerald-950/85 to-emerald-900/70" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-emerald-400/10 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-20 h-72 w-72 rounded-full bg-teal-300/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:px-8 lg:grid-cols-[1.15fr_.85fr] lg:py-24">
            <div class="fade-in">
                <p class="inline-flex items-center gap-2 rounded-full border border-emerald-400/40 bg-emerald-800/60 px-3.5 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-emerald-100">
                    <span class="h-1.5 w-1.5 rounded-full bg-yellow-300"></span>
                    Official School Service Portal
                </p>
                <h1 class="mt-5 max-w-3xl text-4xl font-bold leading-tight text-white sm:text-5xl lg:text-[3.4rem]">
                    Reliable attendance records for every learner
                </h1>
                <p class="mt-5 max-w-2xl text-lg leading-8 text-emerald-100">
                    Supporting daily school operations through accurate QR attendance, organized student records, timely notifications, and accessible reports.
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ auth()->check() ? route(auth()->user()->dashboardRoute()) : route('login') }}"
                       class="rounded-md bg-emerald-600 px-6 py-3 text-center font-bold text-white shadow-lg shadow-emerald-950/30 transition hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-300 focus:ring-offset-2 focus:ring-offset-emerald-900">
                        {{ auth()->check() ? 'Open My Dashboard' : 'Open School Portal' }}
                    </a>
                    <a href="#services"
                       class="rounded-md border border-emerald-300/70 px-6 py-3 text-center font-semibold text-white transition hover:bg-white/10">
                        View Services
                    </a>
                </div>

                <dl class="mt-10 grid max-w-xl grid-cols-2 gap-x-6 gap-y-4 border-t border-white/15 pt-6 text-sm sm:grid-cols-4">
                    @foreach ([
                        ['QR Check-in', 'Fast and accurate'],
                        ['Role Access', 'Secure accounts'],
                        ['Live Records', 'Up to date'],
                        ['Guardian Alerts', 'Timely updates'],
                    ] as $fact)
                        <div>
                            <dt class="font-bold text-white">{{ $fact[0] }}</dt>
                            <dd class="mt-0.5 text-xs text-emerald-200">{{ $fact[1] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <aside class="fade-in fade-in-delay overflow-hidden rounded-xl border border-white/15 bg-white shadow-2xl" aria-label="School information">
                <div class="border-t-4 border-yellow-400 bg-white p-6 sm:p-8">
                    <div class="flex items-center gap-4">
                        @if ($schoolSettings->school_logo_path)
                            <img src="{{ asset('storage/' . $schoolSettings->school_logo_path) }}"
                                 alt="{{ $schoolSettings->school_name }} logo"
                                 class="h-14 w-14 rounded-full object-cover">
                        @else
                            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-700 text-white">
                                <x-ui.icon name="school" class="h-7 w-7" />
                            </span>
                        @endif
                        <div class="min-w-0">
                            <h2 class="truncate text-lg font-bold text-emerald-950">{{ $schoolSettings->school_name }}</h2>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">School Information</p>
                        </div>
                    </div>

                    <dl class="mt-6 space-y-4 text-sm">
                        @if ($schoolSettings->school_address)
                            <div class="flex items-start gap-3">
                                <x-ui.icon name="pin" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" />
                                <div>
                                    <dt class="font-semibold uppercase tracking-wide text-slate-500">Address</dt>
                                    <dd class="mt-0.5 leading-6 text-slate-800">{{ $schoolSettings->school_address }}</dd>
                                </div>
                            </div>
                        @endif
                        @if ($schoolSettings->school_contact_number)
                            <div class="flex items-start gap-3">
                                <x-ui.icon name="phone" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" />
                                <div>
                                    <dt class="font-semibold uppercase tracking-wide text-slate-500">Contact Number</dt>
                                    <dd class="mt-0.5 text-slate-800">{{ $schoolSettings->school_contact_number }}</dd>
                                </div>
                            </div>
                        @endif
                        @if ($schoolSettings->school_email)
                            <div class="flex items-start gap-3">
                                <x-ui.icon name="mail" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" />
                                <div class="min-w-0">
                                    <dt class="font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                                    <dd class="mt-0.5 break-all text-emerald-700">{{ $schoolSettings->school_email }}</dd>
                                </div>
                            </div>
                        @endif
                        @if ($schoolSettings->academic_year)
                            <div class="flex items-start gap-3">
                                <x-ui.icon name="calendar" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" />
                                <div>
                                    <dt class="font-semibold uppercase tracking-wide text-slate-500">School Year</dt>
                                    <dd class="mt-0.5 text-slate-800">{{ $schoolSettings->academic_year }}</dd>
                                </div>
                            </div>
                        @endif
                    </dl>
                </div>
            </aside>
        </div>
    </section>

    {{-- Announcements --}}
    <section id="announcements" class="scroll-mt-24 border-b border-slate-200 bg-slate-50 px-5 py-16 sm:px-8 sm:py-20">
        <div class="mx-auto max-w-7xl">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">School Updates</p>
                    <h2 class="mt-2 text-3xl font-bold text-emerald-950">Announcements</h2>
                    <p class="mt-3 leading-7 text-slate-600">
                        The latest published announcements for the school community.
                    </p>
                </div>
                <a href="{{ route('public-announcements.index') }}"
                   class="inline-flex items-center gap-2 self-start rounded-md border border-emerald-200 bg-white px-4 py-2.5 text-sm font-semibold text-emerald-800 transition hover:border-emerald-300 hover:bg-emerald-50 sm:self-auto">
                    View all announcements
                    <x-ui.icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>

            @if ($announcements->isNotEmpty())
                <div class="mt-10 grid items-stretch gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($announcements as $announcement)
                        <article @class([
                            'group flex h-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md',
                            'ring-2 ring-red-200' => $announcement->isNewFor(),
                        ])>
                            <div @class([
                                'h-1.5 w-full',
                                'bg-yellow-400' => $announcement->is_pinned,
                                'bg-emerald-700' => ! $announcement->is_pinned,
                            ])></div>
                            <div class="flex flex-1 flex-col p-6">
                                <div class="flex items-start gap-3">
                                    <x-ui.announcement-image :announcement="$announcement" variant="thumb" />

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <h3 class="text-lg font-bold leading-snug text-emerald-950">{{ $announcement->title }}</h3>
                                            @if ($announcement->isNewFor())
                                                <span data-announcement-new class="rounded-full bg-red-600 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wide text-white">New</span>
                                            @endif
                                            @if ($announcement->is_pinned)
                                                <span class="rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wide text-yellow-800">Pinned</span>
                                            @endif
                                        </div>
                                        <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                            {{ $announcement->isSchoolWide() ? 'School-wide' : ($announcement->section?->name ?? 'Section') }}
                                            &middot; {{ $announcement->publish_date->format('M j, Y') }}
                                            @if ($announcement->expiration_date)
                                                &middot; until {{ $announcement->expiration_date->format('M j, Y') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <p class="mt-3 line-clamp-4 leading-7 text-slate-600 whitespace-pre-line">{{ $announcement->description }}</p>
                                <a href="{{ route('public-announcements.index') }}"
                                   class="mt-auto inline-flex items-center gap-1.5 pt-5 text-sm font-semibold text-emerald-700 transition hover:text-emerald-900 hover:underline">
                                    Read announcement
                                    <x-ui.icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5" />
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="mt-10 rounded-xl border border-slate-200 bg-white px-6 py-8 text-center text-slate-600">
                    There are no active announcements at this time.
                </p>
            @endif
        </div>
    </section>

    {{-- Services --}}
    <section id="services" class="scroll-mt-24 bg-white px-5 py-16 sm:px-8 sm:py-20">
        <div class="mx-auto max-w-7xl">
            <div class="max-w-2xl">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">School Services</p>
                <h2 class="mt-2 text-3xl font-bold text-emerald-950">Attendance support for the school community</h2>
                <p class="mt-4 leading-7 text-slate-600">
                    The portal provides role-based access for authorized administrators, school personnel, guardians, and students.
                </p>
            </div>

            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['01', 'QR Attendance', 'Accurate and efficient check-in and check-out recording using student QR codes.'],
                    ['02', 'Student Records', 'Organized learner information, sections, attendance history, and status.'],
                    ['03', 'Reports', 'Clear daily summaries and exportable attendance reports for school operations.'],
                    ['04', 'Notifications', 'Timely communication between the school, authorized staff, and guardians.'],
                ] as $service)
                    <article class="flex h-full flex-col rounded-xl border border-slate-200 bg-slate-50 p-6 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:bg-white hover:shadow-md">
                        <span class="text-sm font-bold text-emerald-700">{{ $service[0] }}</span>
                        <h3 class="mt-3 text-lg font-bold text-emerald-950">{{ $service[1] }}</h3>
                        <p class="mt-2.5 leading-7 text-slate-600">{{ $service[2] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- About --}}
    <section id="about-us" class="scroll-mt-24 border-y border-slate-200 bg-slate-50 px-5 py-16 sm:px-8 sm:py-20">
        <div class="mx-auto grid max-w-7xl gap-10 lg:grid-cols-[.7fr_1.3fr] lg:items-start">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">About Us</p>
                <h2 class="mt-2 text-3xl font-bold text-emerald-950">About {{ $schoolSettings->school_name }}</h2>
                <dl class="mt-6 space-y-4 rounded-xl border border-slate-200 bg-white p-6 text-sm shadow-sm">
                    @if ($schoolSettings->principal_name)
                        <div>
                            <dt class="font-semibold uppercase tracking-wide text-slate-500">School Head</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ $schoolSettings->principal_name }}</dd>
                        </div>
                    @endif
                    @if ($schoolSettings->academic_year)
                        <div>
                            <dt class="font-semibold uppercase tracking-wide text-slate-500">Academic Year</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ $schoolSettings->academic_year }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="font-semibold uppercase tracking-wide text-slate-500">Portal</dt>
                        <dd class="mt-1 font-medium text-slate-800">Attendance Monitoring System</dd>
                    </div>
                </dl>
            </div>

            <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-8 leading-8 text-slate-600 shadow-sm lg:p-10">
                <p>
                    {{ $schoolSettings->school_name }} National High School, located in Trece Martires City, Cavite, was originally established in June 2007 as the Trece Martires City National High School &ndash; Cabezas Annex. At its founding, the school had around 17 teachers and initially operated in temporary locations such as an elementary school, barangay church, and barangay hall due to a lack of classrooms. Despite limited facilities, the school continued to function and serve a growing student population with support from local government units and stakeholders. Over time, infrastructure development improved, including the construction of a dedicated school building through the efforts of local officials. In the school year 2015&ndash;2016, the institution began the process of separating from its mother school to better manage academic programs and administration.
                </p>
                <p>
                    [The school's mission, vision, values, programs, and community commitment (not identified yet)]
                </p>
            </div>
        </div>
    </section>

    {{-- Portal call to action --}}
    <section class="bg-emerald-900 px-5 py-14 sm:px-8">
        <div class="mx-auto grid max-w-7xl gap-8 md:grid-cols-[1fr_auto] md:items-center">
            <div>
                <h2 class="text-2xl font-bold text-white">Authorized School Personnel</h2>
                <p class="mt-3 max-w-2xl leading-7 text-emerald-100">
                    Sign in using the account assigned by the school administrator. Access is limited according to your assigned role.
                </p>
            </div>
            <a href="{{ auth()->check() ? route(auth()->user()->dashboardRoute()) : route('login') }}"
               class="rounded-md bg-white px-6 py-3 text-center font-semibold text-emerald-900 transition hover:bg-emerald-50">
                {{ auth()->check() ? 'Go to My Dashboard' : 'Sign in to the Portal' }}
            </a>
        </div>
    </section>

</x-public-layout>
