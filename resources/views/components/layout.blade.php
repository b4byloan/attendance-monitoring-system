@props(['title' => 'Dashboard', 'unreadCount' => 0, 'recentNotifications' => null])

@php
    $transitionLogoUrl = \App\Models\Setting::current()->school_logo_url;
@endphp

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - School Attendance System</title>
    @vite('resources/css/app.css')
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        #page-transition-overlay {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.96);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 180ms ease, visibility 180ms ease;
        }

        #page-transition-overlay.is-active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        #page-transition-overlay .transition-logo {
            height: 6rem;
            width: 6rem;
            border-radius: 9999px;
            object-fit: cover;
            background: #ffffff;
            box-shadow: 0 12px 32px rgba(6, 78, 59, 0.18);
            animation: page-transition-pulse 1.1s ease-in-out infinite;
        }

        #page-transition-overlay .transition-logo-fallback {
            display: flex;
            height: 6rem;
            width: 6rem;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background: #ecfdf5;
            color: #047857;
            box-shadow: 0 12px 32px rgba(6, 78, 59, 0.18);
            animation: page-transition-pulse 1.1s ease-in-out infinite;
        }

        @keyframes page-transition-pulse {
            0%, 100% { transform: scale(0.94); opacity: 0.8; }
            50% { transform: scale(1); opacity: 1; }
        }

        @media (prefers-reduced-motion: reduce) {
            #page-transition-overlay,
            #page-transition-overlay .transition-logo,
            #page-transition-overlay .transition-logo-fallback {
                animation: none;
                transition: none;
            }
        }
    </style>
</head>
<body class="h-full overflow-hidden bg-gray-50 text-gray-900 antialiased">
<div id="page-transition-overlay" aria-hidden="true">
    @if ($transitionLogoUrl)
        <img src="{{ $transitionLogoUrl }}" alt="" class="transition-logo">
    @else
        <span class="transition-logo-fallback">
            <x-ui.icon name="school" class="h-10 w-10" />
        </span>
    @endif
</div>
<x-ui.toast-container />
<div class="flex h-screen overflow-hidden">

    <input type="checkbox" id="sidebar-toggle" class="peer hidden">
    <div class="fixed inset-0 z-20 hidden bg-black/40 peer-checked:block lg:hidden"
         onclick="document.getElementById('sidebar-toggle').checked = false"></div>

    <aside class="fixed inset-y-0 left-0 z-30 flex w-64 shrink-0 -translate-x-full flex-col overflow-y-auto border-r border-emerald-950/40 bg-emerald-900 text-emerald-50 transition-transform duration-200 peer-checked:translate-x-0 lg:static lg:translate-x-0">
        <div class="school-brand flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white ring-1 ring-white/20">
                <x-ui.icon name="school" class="school-brand-icon h-5 w-5" />
            </span>
            <a href="{{ route('home') }}" aria-label="Go to homepage" class="group inline-grid overflow-hidden text-base font-bold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                <span class="col-start-1 row-start-1 transition-transform duration-300 ease-in-out group-hover:-translate-y-full group-focus-visible:-translate-y-full motion-reduce:transition-none">School System</span>
                <span aria-hidden="true" class="col-start-1 row-start-1 translate-y-full transition-transform duration-300 ease-in-out group-hover:translate-y-0 group-focus-visible:translate-y-0 motion-reduce:transition-none">To Homepage</span>
            </a>
        </div>

        <nav class="flex-1 space-y-1.5 p-3">
            @php
                $user = auth()->user();
                $navGroups = match(true) {
                    $user->isAdmin() => [
                        'Overview' => [
                            'icon' => 'dashboard',
                            'items' => [
                                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
                            ],
                        ],
                        'User' => [
                            'icon' => 'users',
                            'items' => [
                                ['label' => 'Users', 'route' => 'admin.users.index', 'icon' => 'users'],
                            ],
                        ],
                        'Academic Setup' => [
                            'icon' => 'layers',
                            'items' => [
                                ['label' => 'Manage Sections', 'route' => 'admin.sections.index', 'icon' => 'layers'],
                                ['label' => 'Manage Subjects', 'route' => 'admin.subjects.index', 'icon' => 'scroll-text'],
                            ],
                        ],
                        'Attendance' => [
                            'icon' => 'scan-line',
                            'items' => [
                                ['label' => 'Gate Scans', 'route' => 'scanner.index', 'icon' => 'qr-code'],
                                ['label' => 'Class Attendance', 'route' => 'teacher-scanner.index', 'icon' => 'camera'],
                                ['label' => 'Attendance Reports', 'route' => 'admin.reports.index', 'icon' => 'bar-chart'],
                            ],
                        ],
                        'Announcements' => [
                            'icon' => 'megaphone',
                            'items' => [
                                ['label' => 'Announcements', 'route' => 'announcements.index', 'icon' => 'megaphone'],
                            ],
                        ],
                        'Settings' => [
                            'icon' => 'settings',
                            'items' => [
                                ['label' => 'System Settings', 'route' => 'admin.settings.edit', 'icon' => 'settings'],
                                ['label' => 'Audit Logs', 'route' => 'admin.audit-logs.index', 'icon' => 'scroll-text'],
                                ['label' => 'Backups', 'route' => 'admin.backups.index', 'icon' => 'archive'],
                            ],
                        ],
                    ],
                    $user->isTeachingStaff() => [
                        'Overview' => [
                            'icon' => 'dashboard',
                            'items' => [
                                ['label' => 'Dashboard', 'route' => 'sub-admin.dashboard', 'icon' => 'dashboard'],
                            ],
                        ],
                        'Students' => [
                            'icon' => 'users',
                            'items' => [
                                ['label' => 'Student Attendance', 'route' => 'sub-admin.roster.index', 'icon' => 'users'],
                            ],
                        ],
                        'Attendance' => [
                            'icon' => 'scan-line',
                            'items' => [
                                ['label' => 'Class Attendance', 'route' => 'teacher-scanner.index', 'icon' => 'camera'],
                            ],
                        ],
                        'Announcements' => [
                            'icon' => 'megaphone',
                            'items' => [
                                ['label' => 'Announcements', 'route' => 'announcements.index', 'icon' => 'megaphone'],
                            ],
                        ],
                    ],
                    $user->isGuard() => [
                        'Overview' => [
                            'icon' => 'dashboard',
                            'items' => [
                                ['label' => 'Dashboard', 'route' => 'guard.dashboard', 'icon' => 'dashboard'],
                            ],
                        ],
                        'Attendance' => [
                            'icon' => 'scan-line',
                            'items' => [
                                ['label' => 'Gate Scans', 'route' => 'scanner.index', 'icon' => 'qr-code'],
                            ],
                        ],
                    ],
                    default => [
                        'Overview' => [
                            'icon' => 'dashboard',
                            'items' => [
                                ['label' => 'Dashboard', 'route' => 'parent.dashboard', 'icon' => 'dashboard'],
                            ],
                        ],
                        'Announcements' => [
                            'icon' => 'megaphone',
                            'items' => [
                                ['label' => 'Announcements', 'route' => 'parent.announcements', 'icon' => 'megaphone'],
                            ],
                        ],
                    ],
                };
            @endphp

            @foreach ($navGroups as $groupName => $group)
                @php
                    $groupActive = collect($group['items'])->contains(function (array $item): bool {
                        return request()->routeIs($item['route']) || request()->routeIs($item['route'] . '.*');
                    });
                @endphp

                @if (count($group['items']) === 1)
                    @php $item = $group['items'][0]; @endphp
                    <a href="{{ route($item['route']) }}"
                       @class([
                           'flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-white/60',
                           'bg-white text-emerald-900 shadow-sm' => $groupActive,
                           'text-emerald-100 hover:bg-white/10 hover:text-white' => ! $groupActive,
                       ])>
                        <x-ui.icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @else
                    <details class="group" @if ($groupActive) open @endif>
                        <summary class="{{ $groupActive ? 'bg-white/15 text-white' : 'text-emerald-100 hover:bg-white/10 hover:text-white' }} flex cursor-pointer list-none items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-white/60">
                            <x-ui.icon :name="$group['icon']" class="h-4 w-4 shrink-0" />
                            <span class="flex-1">{{ $groupName }}</span>
                            <x-ui.icon name="chevron-down" class="h-4 w-4 shrink-0 opacity-70 transition-transform group-open:rotate-180" />
                        </summary>
                        <div class="mt-1 ml-4 space-y-0.5 border-l border-white/15 py-1 pl-3">
                            @foreach ($group['items'] as $item)
                                @php $active = request()->routeIs($item['route']) || request()->routeIs($item['route'] . '.*'); @endphp
                                <a href="{{ route($item['route']) }}"
                                   class="{{ $active ? 'bg-white text-emerald-900 shadow-sm' : 'text-emerald-100 hover:bg-white/10 hover:text-white' }} flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium transition">
                                    <x-ui.icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif
            @endforeach
        </nav>
    </aside>

    <div class="flex min-h-0 min-w-0 flex-1 flex-col">
        <header class="z-10 flex h-16 shrink-0 items-center justify-between border-b border-gray-200 bg-white px-4 lg:px-8">
            <div class="flex items-center gap-3">
                <label for="sidebar-toggle" class="-ml-1 cursor-pointer rounded-md p-1.5 text-gray-700 transition hover:bg-gray-100 focus-within:ring-2 focus-within:ring-emerald-500 lg:hidden">
                    <span class="sr-only">Open navigation menu</span>
                    <x-ui.icon name="menu" class="h-6 w-6" />
                </label>
                <h1 class="text-lg font-semibold text-gray-900">{{ $title }}</h1>
            </div>
            <div class="flex items-center gap-4">
                <x-ui.account-menu :unread-count="$unreadCount ?? 0" :recent-notifications="$recentNotifications ?? collect()" />
            </div>
        </header>

        <main class="min-h-0 flex-1 overflow-y-auto px-4 pb-4 lg:px-8 lg:pb-8" style="contain: layout paint">
            <div class="">
                {{ $slot }}
            </div>
        </main>
    </div>
</div>

<script>
(function () {
    const overlay = document.getElementById('page-transition-overlay');
    let clearTimer = null;

    const hideOverlay = function () {
        window.clearTimeout(clearTimer);
        clearTimer = null;

        if (overlay) {
            overlay.classList.remove('is-active');
        }
    };

    const showOverlay = function () {
        if (!overlay) {
            return;
        }

        overlay.classList.add('is-active');

        // If the browser never unloads (cancelled navigation, a request that
        // fails, or the user going back mid-load) drop the overlay again so
        // the screen can never stay covered.
        window.clearTimeout(clearTimer);
        clearTimer = window.setTimeout(hideOverlay, 4000);
    };

    // Put back submit buttons that were disabled for a navigation that never
    // finished, so a bfcache restore can still submit the form.
    const restoreSubmitButtons = function () {
        document.querySelectorAll('button[data-original-text]').forEach(function (button) {
            button.innerHTML = button.dataset.originalText;
            button.disabled = false;
            delete button.dataset.originalText;
        });
    };

    // Clears the overlay on first load, on browser back/forward restores
    // (including the bfcache) and whenever the page is shown again.
    window.addEventListener('pageshow', function () {
        hideOverlay();
        restoreSubmitButtons();
    });
    window.addEventListener('popstate', hideOverlay);
    window.addEventListener('pagehide', hideOverlay);
    document.addEventListener('DOMContentLoaded', hideOverlay);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            hideOverlay();
        }
    });

    // Only link clicks that move to a different page earn the overlay.
    // Filters, tabs and pagination that stay on the same path count as minor.
    const navigatesToAnotherPage = function (anchor) {
        if (!anchor || anchor.target === '_blank' || anchor.hasAttribute('download')) {
            return false;
        }

        if (anchor.dataset.noTransition !== undefined) {
            return false;
        }

        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return false;
        }

        const url = new URL(anchor.href, window.location.href);
        if (url.origin !== window.location.origin) {
            return false;
        }

        // Downloads and exports never unload the page, so skip the overlay for them.
        if (/\/(download|export)(\/|$)/i.test(url.pathname)) {
            return false;
        }

        return url.pathname !== window.location.pathname;
    };

    // Forms only earn the overlay when they are a real page-level save, i.e.
    // marked with data-page-transition. Quick actions (delete, unpin, toggle,
    // filter, modal confirmations) leave the screen alone.
    const isMajorFormNavigation = function (form) {
        if (!form || form.dataset.pageTransition === undefined || form.dataset.noTransition !== undefined) {
            return false;
        }

        const target = form.getAttribute('target');
        if (target && target !== '' && target !== '_self') {
            return false;
        }

        const method = (form.getAttribute('method') || 'GET').toUpperCase();

        return method === 'POST' || method === 'PUT';
    };

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const anchor = event.target.closest('a');

        if (!navigatesToAnotherPage(anchor)) {
            return;
        }

        // Let the remaining handlers run first so a prevented navigation never
        // leaves the overlay behind.
        window.setTimeout(function () {
            if (!event.defaultPrevented) {
                showOverlay();
            }
        }, 0);
    });

    document.addEventListener('submit', function (event) {
        const form = event.target;
        const button = form.querySelector('button[type="submit"], button:not([type])');
        const isGetter = (form.getAttribute('method') || 'GET').toUpperCase() === 'GET';

        // Keep the anti double-submit guard for every form that navigates.
        if (!isGetter && button && !button.disabled && form.dataset.noTransition === undefined) {
            button.dataset.originalText = button.innerHTML;
            button.disabled = true;
            button.innerHTML = 'Please wait…';
        }

        if (!isMajorFormNavigation(form)) {
            return;
        }

        window.setTimeout(function () {
            if (!event.defaultPrevented) {
                showOverlay();
            }
        }, 0);
    });
})();
</script>
@include('partials.copy-to-clipboard')
@include('partials.input-masks')
@if (old('_modal'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById(@json(old('_modal')));

            if (modal && typeof modal.showModal === 'function') {
                modal.showModal();
            }
        });
    </script>
@endif
@stack('scripts')
</body>
</html>
