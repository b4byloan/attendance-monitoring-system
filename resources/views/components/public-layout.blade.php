@props(['title' => 'Home', 'schoolSettings', 'active' => null])

@php
    $phoneHref = $schoolSettings->school_contact_number
        ? 'tel:' . preg_replace('/[^0-9+]/', '', $schoolSettings->school_contact_number)
        : null;

    $navigation = [
        ['key' => 'home', 'label' => 'Home', 'url' => route('home')],
        ['key' => 'announcements', 'label' => 'Announcements', 'url' => route('home') . '#announcements'],
        ['key' => 'history', 'label' => 'School History', 'url' => route('school-history')],
        ['key' => 'teachers', 'label' => 'Teachers', 'url' => route('teachers')],
        ['key' => 'about', 'label' => 'About Us', 'url' => route('home') . '#about-us'],
    ];

    $portalUrl = auth()->check() ? route(auth()->user()->dashboardRoute()) : route('login');
    $portalLabel = auth()->check() ? 'My Dashboard' : 'Portal Login';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#064e3b">
    <title>{{ $title }} | {{ $schoolSettings->school_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes fade-in {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-in { animation: fade-in .65s ease-out both; }
        .fade-in-delay { animation-delay: .15s; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .fade-in { animation: none; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    {{-- Non-sticky school information strip --}}
    @if ($schoolSettings->school_address || $schoolSettings->school_contact_number || $schoolSettings->school_email)
        <div class="border-b border-emerald-900 bg-emerald-950 text-emerald-50">
            <div class="mx-auto flex max-w-7xl flex-col gap-1 px-5 py-2 text-xs sm:flex-row sm:items-center sm:justify-between sm:px-8">
                @if ($schoolSettings->school_address)
                    <p class="flex min-w-0 items-center gap-2">
                        <x-ui.icon name="pin" class="h-3.5 w-3.5 shrink-0 text-emerald-300" />
                        <span class="truncate">{{ $schoolSettings->school_address }}</span>
                    </p>
                @endif
                <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
                    @if ($schoolSettings->school_contact_number)
                        <a href="{{ $phoneHref }}" class="flex items-center gap-2 font-medium transition hover:text-white">
                            <x-ui.icon name="phone" class="h-3.5 w-3.5 shrink-0 text-emerald-300" />
                            {{ $schoolSettings->school_contact_number }}
                        </a>
                    @endif
                    @if ($schoolSettings->school_email)
                        <a href="mailto:{{ $schoolSettings->school_email }}" class="hidden items-center gap-2 font-medium transition hover:text-white sm:flex">
                            <x-ui.icon name="mail" class="h-3.5 w-3.5 shrink-0 text-emerald-300" />
                            {{ $schoolSettings->school_email }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Sticky main navigation --}}
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur">
        <nav class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-5 py-3.5 sm:px-8" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
                @if ($schoolSettings->school_logo_path)
                    <img src="{{ asset('storage/' . $schoolSettings->school_logo_path) }}"
                         alt="{{ $schoolSettings->school_name }} logo"
                         class="h-11 w-11 shrink-0 rounded-full object-contain sm:h-12 sm:w-12">
                @else
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-white sm:h-12 sm:w-12">
                        <x-ui.icon name="school" class="h-6 w-6" />
                    </span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-base font-bold leading-tight text-emerald-950 sm:text-lg">{{ $schoolSettings->school_name }}</span>
                    <span class="hidden text-[11px] font-semibold uppercase tracking-wider text-slate-500 sm:block">Attendance Monitoring System</span>
                </span>
            </a>

            <div class="hidden shrink-0 items-center gap-1 lg:flex">
                @foreach ($navigation as $link)
                    <a href="{{ $link['url'] }}"
                       @class([
                           'rounded-md px-3 py-2 text-sm font-semibold transition',
                           'bg-emerald-50 text-emerald-900' => $active === $link['key'],
                           'text-slate-700 hover:bg-emerald-50 hover:text-emerald-900' => $active !== $link['key'],
                       ])>
                        {{ $link['label'] }}
                    </a>
                @endforeach
                <a href="{{ $portalUrl }}"
                   class="ml-2 rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                    {{ $portalLabel }}
                </a>
            </div>

            <button id="public-menu-button" type="button"
                    class="flex shrink-0 items-center justify-center rounded-md border border-slate-300 p-2 text-emerald-950 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-600 lg:hidden"
                    aria-controls="public-menu" aria-expanded="false" aria-label="Open navigation menu">
                <svg id="public-menu-open-icon" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg id="public-menu-close-icon" class="hidden h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </nav>

        <div id="public-menu" class="hidden border-t border-slate-200 bg-white px-5 py-3 shadow-lg sm:px-8 lg:hidden">
            <div class="mx-auto flex max-w-7xl flex-col gap-1">
                @foreach ($navigation as $link)
                    <a href="{{ $link['url'] }}"
                       @class([
                           'rounded-md px-3 py-3 text-sm font-semibold',
                           'bg-emerald-50 text-emerald-900' => $active === $link['key'],
                           'text-slate-700 hover:bg-emerald-50 hover:text-emerald-900' => $active !== $link['key'],
                       ])>
                        {{ $link['label'] }}
                    </a>
                @endforeach
                <a href="{{ $portalUrl }}"
                   class="mt-2 rounded-md bg-emerald-700 px-4 py-3 text-center text-sm font-semibold text-white hover:bg-emerald-800">
                    {{ $portalLabel }}
                </a>
            </div>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer class="bg-emerald-950 px-5 py-12 text-emerald-100 sm:px-8">
        <div class="mx-auto grid max-w-7xl gap-10 md:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    @if ($schoolSettings->school_logo_path)
                        <img src="{{ asset('storage/' . $schoolSettings->school_logo_path) }}"
                             alt="{{ $schoolSettings->school_name }} logo"
                             class="h-12 w-12 shrink-0 rounded-full bg-white object-contain p-1">
                    @else
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-white/20">
                            <x-ui.icon name="school" class="h-6 w-6" />
                        </span>
                    @endif
                    <span class="min-w-0">
                        <span class="block truncate text-lg font-bold text-white">{{ $schoolSettings->school_name }}</span>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-emerald-300">Attendance Monitoring System</span>
                    </span>
                </a>

                <address class="mt-5 space-y-2.5 text-sm not-italic leading-6 text-emerald-200">
                    @if ($schoolSettings->school_address)
                        <p class="flex items-start gap-2.5">
                            <x-ui.icon name="pin" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-400" />
                            <span>{{ $schoolSettings->school_address }}</span>
                        </p>
                    @endif
                    @if ($schoolSettings->school_contact_number)
                        <p class="flex items-center gap-2.5">
                            <x-ui.icon name="phone" class="h-4 w-4 shrink-0 text-emerald-400" />
                            <a href="{{ $phoneHref }}" class="transition hover:text-white">{{ $schoolSettings->school_contact_number }}</a>
                        </p>
                    @endif
                    @if ($schoolSettings->school_email)
                        <p class="flex items-center gap-2.5">
                            <x-ui.icon name="mail" class="h-4 w-4 shrink-0 text-emerald-400" />
                            <a href="mailto:{{ $schoolSettings->school_email }}" class="break-all transition hover:text-white">{{ $schoolSettings->school_email }}</a>
                        </p>
                    @endif
                </address>
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-widest text-emerald-400">Explore</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('home') }}" class="transition hover:text-white">Home</a></li>
                    <li><a href="{{ route('home') }}#about-us" class="transition hover:text-white">About the School</a></li>
                    <li><a href="{{ route('teachers') }}" class="transition hover:text-white">Our Teachers</a></li>
                    <li><a href="{{ route('school-history') }}" class="transition hover:text-white">School History</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-widest text-emerald-400">School Portal</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ $portalUrl }}" class="transition hover:text-white">{{ $portalLabel }}</a></li>
                    <li><a href="{{ route('public-announcements.index') }}" class="transition hover:text-white">All Announcements</a></li>
                    <li><a href="{{ route('home') }}#services" class="transition hover:text-white">School Services</a></li>
                    <li><a href="{{ route('home') }}#announcements" class="transition hover:text-white">Latest Updates</a></li>
                </ul>
            </div>
        </div>

        <div class="mx-auto mt-10 flex max-w-7xl flex-col gap-2 border-t border-white/15 pt-6 text-xs text-emerald-300 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ $schoolSettings->school_name }}. All rights reserved.</p>
            <p>
                {{ $schoolSettings->principal_name ? 'School Head: ' . $schoolSettings->principal_name : 'Official School Attendance Portal' }}
                @if ($schoolSettings->academic_year)
                    <span aria-hidden="true">&middot;</span> School Year {{ $schoolSettings->academic_year }}
                @endif
            </p>
        </div>
    </footer>

    <script>
        const publicMenuButton = document.getElementById('public-menu-button');
        const publicMenu = document.getElementById('public-menu');
        const publicMenuOpenIcon = document.getElementById('public-menu-open-icon');
        const publicMenuCloseIcon = document.getElementById('public-menu-close-icon');

        function setPublicMenu(open) {
            publicMenu.classList.toggle('hidden', !open);
            publicMenuOpenIcon.classList.toggle('hidden', open);
            publicMenuCloseIcon.classList.toggle('hidden', !open);
            publicMenuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            publicMenuButton.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
        }

        publicMenuButton.addEventListener('click', function () {
            setPublicMenu(publicMenu.classList.contains('hidden'));
        });

        publicMenu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                setPublicMenu(false);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setPublicMenu(false);
                publicMenuButton.focus();
            }
        });
    </script>
</body>
</html>
