<x-layout title="Subject Management" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <x-ui.search-bar flush>
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs text-gray-500 mb-1">Search</label>
                <x-ui.form-field icon="search">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by name or code"
                           class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
                </x-ui.form-field>
            </div>
            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
            <x-ui.button type="button" onclick="document.getElementById('add-subject-modal').showModal()"><x-ui.icon name="plus" class="h-4 w-4" /> Add Subject</x-ui.button>
            @if (request('search'))
                <a href="{{ route('admin.subjects.index') }}" class="text-sm text-gray-500 hover:underline">Clear</a>
            @endif
        </form>
    </x-ui.search-bar>

    <x-ui.card>
        <x-ui.table>
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">#</th>
                    <th class="px-4 py-3 text-left">Subject</th>
                    <th class="px-4 py-3 text-left">Code</th>
                    <th class="px-4 py-3 text-left">Teachers</th>
                    <th class="px-4 py-3 text-left">Records</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($subjects as $subject)
                    <tr>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $subjects->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium">{{ $subject->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $subject->code }}</td>
                        <td class="px-4 py-3">{{ $subject->teachers_count }}</td>
                        <td class="px-4 py-3">{{ $subject->attendance_records_count }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge color="{{ $subject->isActive() ? 'green' : 'gray' }}">{{ ucfirst($subject->status) }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <a href="{{ route('admin.subjects.show', $subject) }}" class="whitespace-nowrap text-emerald-600 hover:underline">View/Edit</a>
                                <button type="button" onclick="document.getElementById('subject-status-modal-{{ $subject->id }}').showModal()" class="whitespace-nowrap text-amber-600 hover:underline">
                                    {{ $subject->isActive() ? 'Deactivate' : 'Activate' }}
                                </button>
                                <button type="button" onclick="document.getElementById('subject-delete-modal-{{ $subject->id }}').showModal()" class="whitespace-nowrap text-red-600 hover:underline">Delete</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-ui.empty-state message="No subjects yet." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </x-ui.card>

    <div class="mt-4">{{ $subjects->links() }}</div>

    @foreach ($subjects as $subject)
        <x-ui.confirm-modal
            id="subject-status-modal-{{ $subject->id }}"
            title="{{ $subject->isActive() ? 'Deactivate' : 'Activate' }} {{ $subject->name }}?"
            form-action="{{ route('admin.subjects.toggle-status', $subject) }}"
            form-method="PATCH"
            confirm-label="{{ $subject->isActive() ? 'Yes, deactivate' : 'Yes, activate' }}"
            warning="{{ $subject->isActive() ? 'Inactive subjects disappear from the teacher scanner until reactivated.' : 'The subject becomes available in the teacher scanner immediately.' }}">
            This changes the subject status right away.
        </x-ui.confirm-modal>

        <x-ui.confirm-modal
            id="subject-delete-modal-{{ $subject->id }}"
            title="Delete {{ $subject->name }}?"
            form-action="{{ route('admin.subjects.destroy', $subject) }}"
            form-method="DELETE"
            confirm-label="Yes, delete"
            :countdown="5">
            Subjects with existing attendance records cannot be deleted; deactivate them instead.
        </x-ui.confirm-modal>
    @endforeach

    <x-ui.form-modal id="add-subject-modal" title="Add Subject" action="{{ route('admin.subjects.store') }}" submit-label="Create Subject">
        @include('admin.subjects._form', ['showActions' => false])
    </x-ui.form-modal>

</x-layout>
