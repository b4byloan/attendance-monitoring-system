@props([
    'announcements',
    'canCreate' => false,
    'canManage' => false,
    'totalAnnouncements' => 0,
    'createModalId' => 'add-announcement-modal',
    'deleteAllModalId' => 'delete-all-announcements',
])

@php
    $items = $announcements instanceof \Illuminate\Contracts\Pagination\Paginator
        ? collect($announcements->items())
        : collect($announcements);

    $total = method_exists($announcements, 'total') ? (int) $announcements->total() : $items->count();
    $isPaginated = method_exists($announcements, 'links') && method_exists($announcements, 'hasPages');

    $filters = [
        'all' => ['label' => 'All', 'count' => $items->count()],
        'school' => ['label' => 'School-wide', 'count' => $items->whereNull('section_id')->count()],
        'section' => ['label' => 'Section', 'count' => $items->whereNotNull('section_id')->count()],
        'pinned' => ['label' => 'Pinned', 'count' => $items->where('is_pinned', true)->count()],
    ];

    $currentUser = auth()->user();
    $emptyMessage = request('search') ? 'No announcements match your search.' : 'No announcements yet.';
@endphp

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12" data-announcement-browser>
    {{-- Left: pinned navigation, filters and compact index. The sticky offset
         clears the app's sticky top bar; no ancestor clips overflow, so
         position: sticky keeps working while the feed scrolls. --}}
    <aside class="min-w-0 lg:col-span-4 lg:sticky lg:top-20" data-announcement-sidebar>
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <form method="GET" action="{{ url()->current() }}" role="search" class="border-b border-gray-100 p-4">
                <label for="announcement-search" class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-500">
                    Search announcements
                </label>
                <x-ui.form-field icon="search">
                    <input id="announcement-search" type="search" name="search" value="{{ request('search') }}"
                           placeholder="Search announcements by title..."
                           class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
                </x-ui.form-field>
                <div class="mt-2 flex items-center gap-2">
                    <x-ui.button type="submit" variant="secondary" size="sm">Search</x-ui.button>
                    @if (request('search'))
                        <a href="{{ url()->current() }}" class="text-xs font-medium text-gray-500 hover:text-gray-800 hover:underline">Clear</a>
                    @endif
                </div>
            </form>

            <div class="flex flex-wrap gap-1 border-b border-gray-100 px-3 pt-2" role="tablist" aria-label="Announcement filters" data-announcement-filters>
                @foreach ($filters as $key => $filter)
                    <button type="button" role="tab" data-announcement-filter="{{ $key }}"
                            aria-selected="{{ $key === 'all' ? 'true' : 'false' }}"
                            class="inline-flex items-center gap-1.5 border-b-2 px-2 py-2 text-sm font-medium transition {{ $key === 'all' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-gray-500 hover:border-emerald-200 hover:text-emerald-700' }}">
                        {{ $filter['label'] }}
                        <span class="rounded-full bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600" data-filter-count>{{ $filter['count'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-2 px-4 py-2 text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                <span data-announcement-count>Showing {{ $items->count() }} {{ Str::plural('announcement', $items->count()) }}</span>
                <span class="text-emerald-700">Newest first</span>
            </div>

            <ul class="max-h-[26rem] space-y-1 overflow-y-auto px-2 pb-2" data-announcement-index>
                @forelse ($items as $a)
                    <li data-announcement-row
                        data-audience="{{ $a->isSchoolWide() ? 'school' : 'section' }}"
                        data-pinned="{{ $a->is_pinned ? '1' : '0' }}">
                        <a href="#announcement-{{ $a->id }}" data-announcement-jump="{{ $a->id }}"
                           class="flex items-center gap-3 rounded-lg px-2 py-2 transition hover:bg-emerald-50">
                            <x-ui.announcement-image :announcement="$a" variant="thumb" size="sm" />

                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-gray-900" data-index-title>
                                    {{ $a->title }}
                                </span>
                                <span class="mt-0.5 block truncate text-[11px] uppercase tracking-wide text-gray-500">
                                    {{ $a->isSchoolWide() ? 'School-wide' : ($a->section->name ?? 'Section') }}
                                    &middot; {{ $a->publish_date?->format('M j, Y') ?? '—' }}
                                </span>
                            </span>

                            @if ($a->isNewFor($currentUser))
                                <span data-announcement-new class="shrink-0 rounded-full bg-red-600 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-white">New</span>
                            @endif

                            @if ($a->is_pinned)
                                <x-ui.icon name="pin" class="h-3.5 w-3.5 shrink-0 text-amber-500" />
                            @endif
                        </a>
                    </li>
                @empty
                    <li class="px-3 py-6 text-center text-sm text-gray-500">{{ $emptyMessage }}</li>
                @endforelse
            </ul>

            @if ($isPaginated && $announcements->hasPages())
                <div class="border-t border-gray-100 px-3 py-2 [&_nav]:text-xs" data-announcement-pagination>
                    {{ $announcements->onEachSide(0)->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </aside>
    {{-- Right: the announcement feed, scrolling with the page. --}}
    <section class="min-w-0 lg:col-span-8" data-announcement-feed-wrapper>
        @if ($canCreate || ($canManage && $totalAnnouncements > 0))
            <div class="mb-4 flex flex-wrap items-center justify-end gap-2">
                @if ($canManage && $totalAnnouncements > 0)
                    <x-ui.button type="button" variant="danger" onclick="document.getElementById('{{ $deleteAllModalId }}').showModal()">
                        <x-ui.icon name="trash" class="h-4 w-4" /> Delete All
                    </x-ui.button>
                @endif
                @if ($canCreate)
                    <x-ui.button type="button" onclick="document.getElementById('{{ $createModalId }}').showModal()">
                        <x-ui.icon name="plus" class="h-4 w-4" /> Create Announcements
                    </x-ui.button>
                @endif
            </div>
        @endif

        <div class="space-y-5" data-announcement-feed>
            @forelse ($items as $a)
                @php
                    $canEdit = $currentUser && ($currentUser->isAdmin() || $a->author_id === $currentUser->id);
                @endphp
                <article id="announcement-{{ $a->id }}"
                         data-announcement-card
                         data-audience="{{ $a->isSchoolWide() ? 'school' : 'section' }}"
                         data-pinned="{{ $a->is_pinned ? '1' : '0' }}"
                         @class([
                             'scroll-mt-24 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm',
                             'border-t-4 border-t-amber-400' => $a->is_pinned,
                             'ring-2 ring-red-200/70' => $a->isNewFor($currentUser),
                         ])>
                    <div class="p-5 sm:p-6">
                        @if ($a->image_path)
                            <x-ui.announcement-image :announcement="$a" variant="full" class="mb-5 max-h-[600px]" />
                        @endif

                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($a->isNewFor($currentUser))
                                <span data-announcement-new class="inline-flex items-center rounded-full bg-red-600 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white">New</span>
                            @endif
                            <x-ui.badge color="{{ $a->isSchoolWide() ? 'emerald' : 'blue' }}">
                                {{ $a->isSchoolWide() ? 'School-wide' : ($a->section->name ?? 'Section') }}
                            </x-ui.badge>
                            @if ($a->is_pinned)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-amber-800">
                                    <x-ui.icon name="pin" class="h-3 w-3" /> Pinned
                                </span>
                            @endif
                            @if ($a->status === 'draft')
                                <x-ui.badge color="gray">Draft</x-ui.badge>
                            @endif
                        </div>

                        <h2 class="mt-3 break-words text-xl font-bold leading-snug text-gray-900">{{ $a->title }}</h2>

                        <p class="mt-1 text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                            By {{ $a->author->name ?? 'Unknown' }}
                            &middot; Published {{ $a->publish_date?->format('M j, Y') ?? '—' }}
                            @if ($a->expiration_date)
                                &middot; Expires {{ $a->expiration_date->format('M j, Y') }}
                            @endif
                        </p>

                        <div class="mt-4 whitespace-pre-line text-sm leading-7 text-gray-700">{{ $a->description }}</div>

                        @if ($canEdit)
                            <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-gray-100 pt-3 text-sm">
                                <a href="{{ route('announcements.edit', $a) }}" class="font-medium text-emerald-600 hover:underline">Edit</a>
                                <button type="button" onclick="document.getElementById('delete-modal-{{ $a->id }}').showModal()" class="font-medium text-red-600 hover:underline">Delete</button>
                                @if ($currentUser->isAdmin())
                                    <form method="POST" action="{{ route('announcements.toggle-pin', $a) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button class="font-medium text-amber-600 hover:underline">{{ $a->is_pinned ? 'Unpin' : 'Pin' }}</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <x-ui.card>
                    <x-ui.empty-state message="{{ $emptyMessage }}" />
                </x-ui.card>
            @endforelse
        </div>
    </section>
</div>

@once
    <script>
        (function () {
            const root = document.querySelector('[data-announcement-browser]');

            if (! root) {
                return;
            }

            const rows = Array.from(root.querySelectorAll('[data-announcement-row]'));
            const cards = Array.from(root.querySelectorAll('[data-announcement-card]'));
            const tabs = Array.from(root.querySelectorAll('[data-announcement-filter]'));
            const counter = root.querySelector('[data-announcement-count]');
            const activeClasses = ['bg-emerald-50', 'ring-1', 'ring-emerald-200'];

            const matches = (element, filter) => {
                if (filter === 'all') {
                    return true;
                }

                if (filter === 'pinned') {
                    return element.dataset.pinned === '1';
                }

                return element.dataset.audience === filter;
            };

            const applyFilter = (filter) => {
                let visible = 0;

                rows.forEach((row) => {
                    row.classList.toggle('hidden', ! matches(row, filter));
                });

                cards.forEach((card) => {
                    const show = matches(card, filter);

                    card.classList.toggle('hidden', ! show);

                    if (show) {
                        visible += 1;
                    }
                });

                tabs.forEach((tab) => {
                    const active = tab.dataset.announcementFilter === filter;

                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                    tab.classList.toggle('border-emerald-600', active);
                    tab.classList.toggle('text-emerald-700', active);
                    tab.classList.toggle('border-transparent', ! active);
                    tab.classList.toggle('text-gray-500', ! active);
                });

                if (counter) {
                    counter.textContent = 'Showing ' + visible + ' announcement' + (visible === 1 ? '' : 's');
                }
            };

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => applyFilter(tab.dataset.announcementFilter));
            });

            const setActive = (id) => {
                rows.forEach((row) => {
                    const link = row.querySelector('[data-announcement-jump]');
                    const active = link && link.dataset.announcementJump === String(id);

                    activeClasses.forEach((name) => row.classList.toggle(name, active));
                });
            };

            root.querySelectorAll('[data-announcement-jump]').forEach((link) => {
                link.addEventListener('click', (event) => {
                    const card = document.getElementById('announcement-' + link.dataset.announcementJump);

                    if (! card) {
                        return;
                    }

                    event.preventDefault();
                    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    setActive(link.dataset.announcementJump);
                });
            });

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            setActive(entry.target.id.replace('announcement-', ''));
                        }
                    });
                }, { rootMargin: '-30% 0px -60% 0px' });

                cards.forEach((card) => observer.observe(card));
            }
        })();
    </script>
@endonce
