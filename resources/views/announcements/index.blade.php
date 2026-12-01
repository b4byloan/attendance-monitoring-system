<x-layout title="Announcements" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <x-ui.search-bar flush>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[200px] flex-1">
                <label for="announcement-search" class="mb-1 block text-xs text-gray-500">Search by title</label>
                <x-ui.form-field icon="search">
                    <input id="announcement-search" type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search announcements by title"
                           class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
                </x-ui.form-field>
            </div>
            <div class="min-w-[170px]">
                <label for="announcement-audience" class="mb-1 block text-xs text-gray-500">Audience</label>
                <select id="announcement-audience" name="audience" onchange="this.form.submit()"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">All audiences</option>
                    <option value="school" @selected($audience === 'school')>School-wide</option>
                    <option value="section" @selected($audience === 'section')>Section only</option>
                </select>
            </div>
            <div class="min-w-[170px]">
                <label for="announcement-grade-level" class="mb-1 block text-xs text-gray-500">Grade Level</label>
                <select id="announcement-grade-level" name="grade_level" onchange="this.form.submit()"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">All grade levels</option>
                    @foreach ($gradeLevels as $level)
                        <option value="{{ $level }}" @selected($gradeLevel === $level)>{{ $level }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
            @if ($canCreate)
                <x-ui.button type="button" onclick="document.getElementById('add-announcement-modal').showModal()">
                    <x-ui.icon name="plus" class="h-4 w-4" /> Create Announcements
                </x-ui.button>
            @endif
            @if ($totalAnnouncements > 0)
                <x-ui.button type="button" variant="danger" onclick="document.getElementById('delete-all-announcements').showModal()">
                    <x-ui.icon name="trash" class="h-4 w-4" /> Delete All
                </x-ui.button>
            @endif
            @if (request()->filled('search') || request()->filled('audience') || request()->filled('grade_level'))
                <a href="{{ route('announcements.index') }}" class="text-sm text-gray-500 hover:underline">Clear</a>
            @endif
        </form>
    </x-ui.search-bar>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($announcements as $a)
            @php
                $canManage = auth()->user()->isAdmin() || $a->author_id === auth()->id();
                $isNew = $a->isNewFor(auth()->user());
            @endphp
            <article @class([
                'flex h-full min-w-0 flex-col overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm transition hover:shadow-md',
                'border-t-4 border-t-amber-400' => $a->is_pinned,
                'ring-2 ring-red-200/70' => $isNew,
            ])>
                <div class="flex flex-1 flex-col gap-3 p-4">
                    @if ($a->image_path)
                        <x-ui.announcement-image :announcement="$a" variant="full" />
                    @endif

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($isNew)
                            <span data-announcement-new class="inline-flex items-center rounded-full bg-red-600 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white">
                                New
                            </span>
                        @endif
                        @if ($a->is_pinned)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-amber-800">
                                <x-ui.icon name="pin" class="h-3 w-3" /> Pinned
                            </span>
                        @endif
                        <x-ui.badge color="{{ $a->isSchoolWide() ? 'emerald' : 'blue' }}">
                            {{ $a->isSchoolWide() ? 'School-wide' : ($a->section->name ?? 'Section') }}
                        </x-ui.badge>
                        @if ($a->status === 'draft')
                            <x-ui.badge color="gray">Draft</x-ui.badge>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-start gap-3 align-center">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                <x-ui.icon name="megaphone" class="h-4 w-4" />
                            </span>
                            <h3 class="break-words text-base font-bold leading-snug text-gray-900">{{ $a->title }}</h3>
                        </div>

                        <p class="mt-1 text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                            By {{ $a->author->name ?? 'Unknown' }} &middot; Published {{ $a->publish_date->format('M j, Y') }}
                            @if ($a->expiration_date) &middot; Expires {{ $a->expiration_date->format('M j, Y') }} @endif
                        </p>
                    </div>

                    <p class="line-clamp-4 whitespace-pre-line text-sm leading-6 text-gray-600">{{ $a->description }}</p>

                    @if ($canManage)
                        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-gray-100 pt-3 text-sm">
                            <a href="{{ route('announcements.edit', $a) }}" class="font-medium text-emerald-600 hover:underline">Edit</a>
                            <button type="button" onclick="document.getElementById('delete-modal-{{ $a->id }}').showModal()" class="font-medium text-red-600 hover:underline">Delete</button>
                            @if (auth()->user()->isAdmin())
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
            <div class="sm:col-span-2 xl:col-span-3">
                <x-ui.card>
                    <x-ui.empty-state message="{{ request('search') ? 'No announcements match your search.' : 'No announcements yet.' }}" />
                </x-ui.card>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $announcements->links() }}</div>

    @foreach ($announcements as $a)
        @php $canManage = auth()->user()->isAdmin() || $a->author_id === auth()->id(); @endphp
        @if ($canManage)
            <x-ui.confirm-modal
                id="delete-modal-{{ $a->id }}"
                title="Delete '{{ $a->title }}'?"
                form-action="{{ route('announcements.destroy', $a) }}"
                form-method="DELETE"
                confirm-label="Yes, delete"
                :countdown="5">
                This permanently removes the announcement.
            </x-ui.confirm-modal>
        @endif
    @endforeach

    @if ($totalAnnouncements > 0)
        <x-ui.confirm-modal
            id="delete-all-announcements"
            title="{{ auth()->user()->isAdmin() ? 'Delete all announcements?' : 'Delete all announcements you created?' }}"
            form-action="{{ route('announcements.destroy-all') }}"
            form-method="DELETE"
            confirm-label="Yes, delete all"
            :countdown="5"
            warning="{{ auth()->user()->isAdmin() ? 'This permanently removes every announcement in the system, including drafts, pinned posts, and their images. This cannot be undone.' : 'This permanently removes only the announcements you created. Announcements posted by other staff stay in place.' }}">
            @if (auth()->user()->isAdmin())
                All {{ $totalAnnouncements }} {{ Str::plural('announcement', $totalAnnouncements) }} will be deleted, not just the ones matching the current filters.
            @else
                Your {{ $totalAnnouncements }} {{ Str::plural('announcement', $totalAnnouncements) }} will be deleted, not just the ones matching the current filters.
            @endif
        </x-ui.confirm-modal>
    @endif

    @if ($canCreate)
        <x-ui.form-modal id="add-announcement-modal" title="New Announcement" action="{{ route('announcements.store') }}" submit-label="Publish / Save" enctype="multipart/form-data">
            @include('announcements._form')
        </x-ui.form-modal>
    @endif

</x-layout>
