<x-layout title="Manage Students" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <x-ui.search-bar flush>
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs text-gray-500 mb-1">Search</label>
                <x-ui.form-field icon="search">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by LRN, name, or ID"
                           class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
                </x-ui.form-field>
            </div>
            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
            <x-ui.button type="button" onclick="document.getElementById('add-student-modal').showModal()"><x-ui.icon name="plus" class="h-4 w-4" /> Add Student</x-ui.button>
            @if (request('search'))
                <a href="{{ route('admin.students.index') }}" class="text-sm text-gray-500 hover:underline">Clear</a>
            @endif
        </form>
    </x-ui.search-bar>

    <x-ui.card>
        <form method="POST" action="{{ route('admin.students.bulk-destroy') }}" id="bulk-form-students-manage" data-bulk-form>
            @csrf
            @method('DELETE')
            <x-ui.bulk-toolbar modal-id="bulk-delete-students-manage" />
        <x-ui.table>
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                <tr>
                    <th class="w-10 px-4 py-3 text-left">
                        <input type="checkbox" data-bulk-check-all aria-label="Select all students"
                               class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                    </th>
                    <th class="px-4 py-3 text-left">#</th>
                    <x-ui.sortable-th column="lrn" label="LRN" />
                    <x-ui.sortable-th column="name" label="Name" />
                    <x-ui.sortable-th column="section" label="Section" />
                    <x-ui.sortable-th column="email" label="Email" />
                    <x-ui.sortable-th column="status" label="Status" />
                    <th class="px-4 py-3 text-left">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($students as $student)
                    <tr>
                        <td class="px-4 py-3">
                            <input type="checkbox" name="ids[]" value="{{ $student->id }}" data-bulk-checkbox
                                   aria-label="Select {{ $student->full_name }}"
                                   class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $students->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3">
                            <span class="flex items-center gap-2">
                                <span class="font-mono text-xs">{{ $student->lrn }}</span>
                                <x-ui.copy-button :value="$student->lrn" />
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ $student->full_name }}</td>
                        <td class="px-4 py-3">
                            @if ($student->section)
                                <a href="{{ route('admin.sections.show', $student->section) }}"
                                   title="View section {{ $student->section->name }}"
                                   class="inline-flex items-center rounded-sm bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 transition hover:bg-indigo-200 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                    {{ $student->section->name }}
                                </a>
                            @else
                                <x-ui.optional-value />
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($student->user?->email)
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="min-w-0 break-all">{{ $student->user->email }}</span>
                                    <x-ui.copy-button :value="$student->user->email" what="email" :icon-only="true" />
                                </span>
                            @else
                                <span class="text-xs text-gray-400">Not registered</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge color="{{ $student->status === 'active' ? 'green' : 'gray' }}">
                                {{ ucfirst($student->status) }}
                            </x-ui.badge>
                                    @if ($student->isLateFlaggedAgainst($lateThreshold ?? 3))
                                        <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800" title="{{ $student->late_count }} late check-ins (threshold {{ $lateThreshold ?? 3 }})" data-late-flag="1">
                                            <x-ui.icon name="flag" class="h-3 w-3" /> Late
                                        </span>
                                    @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <a href="{{ route('admin.students.show', $student) }}" class="whitespace-nowrap text-emerald-600 hover:underline">View/Edit</a>
                                <button type="button" onclick="document.getElementById('qr-modal-{{ $student->id }}').showModal()" class="whitespace-nowrap text-purple-600 hover:underline">QR</button>
                                <button type="button" onclick="document.getElementById('delete-modal-{{ $student->id }}').showModal()" class="whitespace-nowrap text-red-600 hover:underline">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-ui.empty-state message="No students yet." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
        </form>
    </x-ui.card>

    <x-ui.confirm-modal
        id="bulk-delete-students-manage"
        title="Delete the selected student records?"
        form-id="bulk-form-students-manage"
        confirm-label="Yes, delete selected"
        :countdown="5"
        warning="Every checked student is deleted permanently together with their portal account, QR and track records, gate and class attendance records, correction requests, guardian links, and related history. This cannot be undone.">
        The checked student records and everything attached to them will be erased from the system.
    </x-ui.confirm-modal>

    <div class="mt-4">{{ $students->links() }}</div>

    @foreach ($students as $student)
        <x-ui.student-qr-modal
            id="qr-modal-{{ $student->id }}"
            :student="$student"
            :data-uri="$student->qrCodeDataUri(240)" />

        <x-ui.confirm-modal
            id="delete-modal-{{ $student->id }}"
            title="Delete {{ $student->full_name }} permanently?"
            form-action="{{ route('admin.students.destroy', $student) }}"
            form-method="DELETE"
            confirm-label="Yes, delete permanently"
            :countdown="5"
            warning="Deleting this student permanently removes their portal account, QR and track records, gate and class attendance records, correction requests, guardian links, and all related history. This cannot be undone.">
            <strong>{{ $student->full_name }}</strong> (LRN {{ $student->lrn }}) and every record attached to them will be erased from the system.
            Print or export the attendance history first if you still need a copy.
        </x-ui.confirm-modal>
    @endforeach

    <x-ui.form-modal id="add-student-modal" title="Add Student" action="{{ route('admin.students.store') }}" submit-label="Save Student">
        @include('admin.students._form')
    </x-ui.form-modal>

    @include('partials.bulk-select')

</x-layout>