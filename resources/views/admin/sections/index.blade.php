<x-layout title="Manage Sections" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <x-ui.search-bar flush>
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs text-gray-500 mb-1">Search</label>
                <x-ui.form-field icon="search">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by name, grade level, or school year"
                           class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
                </x-ui.form-field>
            </div>
            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
            <x-ui.button type="button" onclick="document.getElementById('add-section-modal').showModal()"><x-ui.icon name="plus" class="h-4 w-4" /> Add Section</x-ui.button>
            @if (request('search'))
                <a href="{{ route('admin.sections.index') }}" class="text-sm text-gray-500 hover:underline">Clear</a>
            @endif
        </form>
    </x-ui.search-bar>

    <x-ui.card>
        <form method="POST" action="{{ route('admin.sections.bulk-destroy') }}" id="bulk-form-sections" data-bulk-form>
            @csrf
            @method('DELETE')
            <x-ui.bulk-toolbar modal-id="bulk-delete-sections" />
        <x-ui.table>
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                <tr>
                    <th class="w-10 px-4 py-3 text-left">
                        <input type="checkbox" data-bulk-check-all aria-label="Select all sections"
                               class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                    </th>
                    <th class="px-4 py-3 text-left">#</th>
                    <th class="px-4 py-3 text-left">Name</th>
                    <th class="px-4 py-3 text-left">Grade Level</th>
                    <th class="px-4 py-3 text-left">School Year</th>
                    <th class="px-4 py-3 text-left">Teachers</th>
                    <th class="px-4 py-3 text-left">Students</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($sections as $section)
                    <tr>
                        <td class="px-4 py-3">
                            <input type="checkbox" name="ids[]" value="{{ $section->id }}" data-bulk-checkbox
                                   aria-label="Select {{ $section->name }}"
                                   class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $sections->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium">{{ $section->name }}</td>
                        <td class="px-4 py-3">{{ $section->grade_level }}</td>
                        <td class="px-4 py-3">{{ $section->school_year }}</td>
                        <td class="px-4 py-3 max-w-md text-wrap text-slate-800">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @forelse ($section->teachers as $teacher)
                                    <a href="{{ route('admin.users.edit', $teacher) }}"
                                       title="View teacher {{ $teacher->name }}"
                                       class="inline-flex items-center rounded-sm bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 transition hover:bg-indigo-200 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                        {{ $teacher->name }}
                                    </a>
                                @empty
                                    <x-ui.optional-value fallback="Unassigned" />
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            {{ $section->students_count }}{{ $section->max_capacity ? ' / ' . $section->max_capacity : '' }}
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge color="{{ $section->status === 'active' ? 'green' : 'gray' }}">{{ ucfirst($section->status) }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <a href="{{ route('admin.sections.show', $section) }}" class="whitespace-nowrap text-emerald-600 hover:underline">View/Edit</a>
                                <button type="button" onclick="document.getElementById('status-modal-{{ $section->id }}').showModal()" class="whitespace-nowrap text-amber-600 hover:underline">{{ $section->status === 'active' ? 'Deactivate' : 'Activate' }}</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <x-ui.empty-state message="No sections yet." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
        </form>
    </x-ui.card>

    <x-ui.confirm-modal
        id="bulk-delete-sections"
        title="Delete the selected sections?"
        form-id="bulk-form-sections"
        confirm-label="Yes, delete selected"
        :countdown="5"
        warning="Only the rows checked on this page are deleted, and this cannot be undone. Sections that still have students assigned are skipped and reported.">
        The checked sections will be removed permanently.
    </x-ui.confirm-modal>

    <div class="mt-4">{{ $sections->links() }}</div>

    @foreach ($sections as $section)
        <x-ui.confirm-modal
            id="status-modal-{{ $section->id }}"
            title="{{ $section->status === 'active' ? 'Deactivate' : 'Activate' }} {{ $section->name }}?"
            form-action="{{ route('admin.sections.toggle-status', $section) }}"
            form-method="PATCH"
            confirm-label="{{ $section->status === 'active' ? 'Yes, deactivate' : 'Yes, activate' }}"
            warning="{{ $section->status === 'active' ? 'Inactive sections are hidden from active lists until reactivated.' : 'The section becomes active again immediately.' }}">
            This changes the section's status right away.
        </x-ui.confirm-modal>
    @endforeach

    <x-ui.form-modal id="add-section-modal" title="Add Section" action="{{ route('admin.sections.store') }}" submit-label="Save Section">
        @include('admin.sections._form')
    </x-ui.form-modal>

    @include('partials.bulk-select')

</x-layout>



