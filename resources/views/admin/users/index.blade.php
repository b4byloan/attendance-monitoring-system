<x-layout title="Users" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    @php
        $tabs = [
            'students' => 'Students',
            'guardians' => 'Guardians',
            'admin' => 'Admin',
            'teachers' => 'Teachers',
            'guard' => 'Guards',
        ];

        $searchPlaceholder = match ($tab) {
            'students' => 'Search by name, LRN, or registered email',
            'guardians' => 'Search by name, email, or phone',
            default => 'Search by name or email',
        };
    @endphp

    @php
        $defaultAccountType = match ($tab) {
            'teachers' => 'teacher',
            'admin' => 'admin',
            'guard' => 'guard',
            default => 'student',
        };
    @endphp

    <div class="mb-6 overflow-x-auto border-b border-gray-200">
        <nav class="flex min-w-max gap-1" aria-label="User categories">
            @foreach ($tabs as $value => $label)
                <a href="{{ route('admin.users.index', ['tab' => $value]) }}"
                   @class([
                       'inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition',
                       'border-emerald-600 text-emerald-700' => $tab === $value,
                       'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' => $tab !== $value,
                   ])>
                    {{ $label }}
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ $tabCounts[$value] }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    <x-ui.search-bar>
        <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="flex-1">
                <label for="user-search" class="sr-only">Search</label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-4 w-4 text-gray-500" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                        </svg>
                    </div>
                    <input id="user-search" type="text" name="search" value="{{ $search }}"
                           placeholder="{{ $searchPlaceholder }}"
                           class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 pl-10 text-sm text-gray-900 focus:border-emerald-500 focus:ring-emerald-500">
                </div>
            </div>
            @if ($tab === 'students')
                <div class="sm:w-56">
                    <label for="user-section-filter" class="sr-only">Section</label>
                    <select id="user-section-filter" name="section"
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">All Sections</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}" @selected((int) request('section') === $section->id)>{{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-300">
                <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                </svg>
                Search
            </button>
            @if ($tab !== 'guardians')
                {{-- Guardians are created by self-registration, so this tab has no Add User action. --}}
                <x-ui.button type="button" variant="primary" size="md" class="bg-emerald-700 hover:bg-emerald-800" onclick="document.getElementById('add-user-modal').showModal()">
                    <x-ui.icon name="plus" class="h-6 w-5   " />    
                    Add User
                </x-ui.button>
            @endif
            @if ($search !== '' || request('section'))
                <a href="{{ route('admin.users.index', ['tab' => $tab]) }}"
                   class="text-sm font-medium text-gray-500 hover:text-gray-900 hover:underline">Clear</a>
            @endif
        </form>
    </x-ui.search-bar>

    @if ($tab === 'students')
        <x-ui.card class="mb-6">
            <h3 class="mb-4 text-base font-semibold text-gray-900">Student Records</h3>
            <form method="POST" action="{{ route('admin.users.bulk-destroy') }}" id="bulk-form-students" data-bulk-form>
                @csrf
                @method('DELETE')
                <input type="hidden" name="tab" value="students">
                <x-ui.bulk-toolbar modal-id="bulk-delete-students" />
            <x-ui.table :fit="true">
                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-700">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3 text-left font-semibold">
                            <input type="checkbox" data-bulk-check-all aria-label="Select all students"
                                   class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        </th>
                        <th scope="col" class="w-12 px-4 py-3 text-left font-semibold">#</th>
                        <x-ui.sortable-th column="lrn" label="LRN" class="font-semibold" />
                        <x-ui.sortable-th column="name" label="Name" class="font-semibold" />
                        <x-ui.sortable-th column="grade_level" label="Grade Level" class="font-semibold" />
                        <x-ui.sortable-th column="section" label="Section" class="font-semibold" />
                        <x-ui.sortable-th column="email" label="Email" class="font-semibold" />
                        <x-ui.sortable-th column="status" label="Status" class="font-semibold" />
                        <th scope="col" class="px-4 py-3 text-left font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse ($students as $student)
                        <tr class="bg-white transition-colors hover:bg-gray-50">
                            <td class="px-4 py-4">
                                <input type="checkbox" name="ids[]" value="{{ $student->id }}" data-bulk-checkbox
                                       aria-label="Select {{ $student->full_name }}"
                                       class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                            </td>
                            <td class="px-4 py-4 text-sm font-medium text-gray-500">{{ $students->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-4">
                                <span class="flex items-center gap-2">
                                    <span class="font-mono text-xs text-gray-700">{{ $student->lrn }}</span>
                                    <x-ui.copy-button :value="$student->lrn" what="LRN" :icon-only="true"/>
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="flex items-center gap-3">
                                    <x-ui.avatar :name="$student->full_name" :photo="$student->photo_path" size="xs" />
                                    <span class="min-w-0 break-words font-semibold text-gray-900">{{ $student->full_name }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                @if ($student->section)
                                    <a href="{{ route('admin.sections.show', $student->section) }}"
                                       title="View section {{ $student->section->name }}"
                                       class="inline-flex items-center rounded-sm bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 transition hover:bg-indigo-200 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                        {{ $student->section->grade_level }}
                                    </a>
                                @else
                                    <x-ui.optional-value />
                                @endif
                            </td>
                            <td class="px-4 py-4">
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
                            <td class="px-4 py-4">
                                @if ($student->user?->email)
                                    <span class="flex flex-wrap items-center gap-2 text-sm text-gray-500">
                                        <span class="min-w-0 break-all">{{ $student->user->email }}</span>
                                        <x-ui.copy-button :value="$student->user->email" what="email" :icon-only="true" />
                                    </span>
                                    @if ($student->user->pendingEmailChangeRequest)
                                        <span class="mt-1 flex flex-wrap items-center gap-1 text-xs font-medium text-amber-700">
                                            <x-ui.icon name="mail" class="h-3.5 w-3.5" />
                                            Requested: <span class="break-all">{{ $student->user->pendingEmailChangeRequest->new_email }}</span>
                                        </span>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400">Not registered</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <x-ui.badge color="{{ $student->status === 'active' ? 'green' : 'gray' }}">{{ ucfirst($student->status) }}</x-ui.badge>
                                    @if ($student->isLateFlaggedAgainst($lateThreshold ?? 3))
                                        <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800" title="{{ $student->late_count }} late check-ins (threshold {{ $lateThreshold ?? 3 }})" data-late-flag="1">
                                            <x-ui.icon name="flag" class="h-3 w-3" /> Late
                                        </span>
                                    @endif
                            </td>
                            <td class="px-4 py-4 text-sm">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <a href="{{ route('admin.students.show', $student) }}" class="whitespace-nowrap font-medium text-emerald-600 hover:underline">View/Edit</a>
                                    <button type="button" onclick="document.getElementById('student-qr-modal-{{ $student->id }}').showModal()" class="whitespace-nowrap font-medium text-purple-600 hover:underline">QR</button>
                                    @if ($student->user)
                                        <button type="button" onclick="document.getElementById('student-reset-password-modal-{{ $student->id }}').showModal()" class="whitespace-nowrap font-medium text-emerald-600 hover:underline">Reset password</button>
                                        <button type="button" onclick="document.getElementById('student-gmail-modal-{{ $student->id }}').showModal()" class="whitespace-nowrap font-medium text-sky-600 hover:underline">Reset Gmail</button>
                                    @endif
                                    <button type="button" onclick="document.getElementById('student-delete-modal-{{ $student->id }}').showModal()" class="whitespace-nowrap font-medium text-red-600 hover:underline">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="bg-white">
                            <td colspan="9" class="px-4 py-6 text-center text-sm text-gray-500">
                                <x-ui.empty-state message="No student records found." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>
            </form>
            <div class="mt-4">{{ $students->links() }}</div>
        </x-ui.card>

        <x-ui.confirm-modal
            id="bulk-delete-students"
            title="Delete the selected student records?"
            form-id="bulk-form-students"
            confirm-label="Yes, delete selected"
            :countdown="5"
            warning="Every checked student is deleted permanently together with their portal account, QR and track records, gate and class attendance records, correction requests, guardian links, and related history. This cannot be undone.">
            The checked student records and everything attached to them will be erased from the system.
        </x-ui.confirm-modal>

        @foreach ($students as $student)
            <x-ui.student-qr-modal
                id="student-qr-modal-{{ $student->id }}"
                :student="$student"
                :data-uri="$student->qrCodeDataUri(240)" />

            <x-ui.confirm-modal
                id="student-delete-modal-{{ $student->id }}"
                title="Delete {{ $student->full_name }} permanently?"
                form-action="{{ route('admin.students.destroy', $student) }}"
                form-method="DELETE"
                confirm-label="Yes, delete permanently"
                :countdown="5"
                warning="Deleting this student permanently removes their portal account, QR and track records, gate and class attendance records, correction requests, guardian links, and all related history. This cannot be undone.">
                <x-slot:fields>
                    <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                </x-slot:fields>
                <strong>{{ $student->full_name }}</strong> (LRN {{ $student->lrn }}) and everything attached to them — including the portal account — will be erased from the system.
                Print or export the attendance history first if you still need a copy.
            </x-ui.confirm-modal>

            @if ($student->user)
                <x-ui.confirm-modal
                    id="student-reset-password-modal-{{ $student->id }}"
                    title="Send a password reset email"
                    form-action="{{ route('admin.students.reset-password', $student) }}"
                    form-method="PATCH"
                    confirm-label="Yes, send reset email"
                    warning="The student's current password stays active until they open the email and set a new one.">
                    A password reset email will be sent to <strong>{{ $student->user->email }}</strong>.
                </x-ui.confirm-modal>

                <x-ui.confirm-modal
                    id="student-gmail-modal-{{ $student->id }}"
                    title="Reset the Gmail for {{ $student->full_name }}?"
                    form-action="{{ route('admin.users.reset-email', $student->user) }}"
                    form-method="PATCH"
                    confirm-label="Reset Gmail"
                    warning="The login Gmail changes immediately and open Gmail change requests are cancelled. The student must verify the new address with a one-time code at the next sign-in.">
                    <x-slot:fields>
                        <div>
                            <label for="student-gmail-{{ $student->id }}" class="mb-1 block text-sm font-medium text-gray-700">New Gmail</label>
                            <input type="email" id="student-gmail-{{ $student->id }}" name="email" required maxlength="255"
                                   value="{{ old('email', $student->user->pendingEmailChangeRequest->new_email ?? $student->user->email) }}"
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <p class="mt-1 text-xs text-gray-500">Keep the current Gmail to only clear the pending request.</p>
                        </div>
                    </x-slot:fields>
                    Current Gmail: <strong class="break-all">{{ $student->user->email }}</strong>
                    @if ($student->user->pendingEmailChangeRequest)
                        <br>Requested Gmail: <strong class="break-all">{{ $student->user->pendingEmailChangeRequest->new_email }}</strong>
                    @endif
                </x-ui.confirm-modal>
            @endif
        @endforeach
    @elseif ($tab === 'guardians')
        <x-ui.card class="mb-6">
            <h3 class="mb-4 text-base font-semibold text-gray-900">Guardian Records</h3>
            <form method="POST" action="{{ route('admin.users.bulk-destroy') }}" id="bulk-form-guardians" data-bulk-form>
                @csrf
                @method('DELETE')
                <input type="hidden" name="tab" value="guardians">
                <x-ui.bulk-toolbar modal-id="bulk-delete-guardians" />
            <x-ui.table :fit="true">
                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-700">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3 text-left font-semibold">
                            <input type="checkbox" data-bulk-check-all aria-label="Select all guardians"
                                   class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        </th>
                        <th scope="col" class="w-12 px-4 py-3 text-left font-semibold">#</th>
                        <x-ui.sortable-th column="name" label="Name" class="font-semibold" />
                        <x-ui.sortable-th column="contact" label="Contact" class="font-semibold" />
                        <x-ui.sortable-th column="relationship" label="Relationship" class="font-semibold" />
                        <x-ui.sortable-th column="status" label="Status" class="font-semibold" />
                        <x-ui.sortable-th column="students" label="Students" class="font-semibold" />
                        <th scope="col" class="px-4 py-3 text-left font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse ($guardians as $guardian)
                        <tr class="bg-white transition-colors hover:bg-gray-50">
                            <td class="px-4 py-4">
                                <input type="checkbox" name="ids[]" value="{{ $guardian->id }}" data-bulk-checkbox
                                       aria-label="Select {{ $guardian->full_name }}"
                                       class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                            </td>
                            <td class="px-4 py-4 text-sm font-medium text-gray-500">{{ $guardians->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-4">
                                <span class="flex items-center gap-3">
                                    <x-ui.avatar :name="$guardian->full_name" size="xs" />
                                    <span class="min-w-0 break-words font-semibold text-gray-900">{{ $guardian->full_name }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-500">
                                <div class="flex flex-wrap items-center gap-2">
                                    {{ $guardian->phone_number }}
                                    <x-ui.copy-button :value="$guardian->phone_number" what="phone number" :icon-only="true" />
                                </div>
                                @if ($guardian->email)
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-400">
                                        <span class="min-w-0 break-all">{{ $guardian->email }}</span>
                                        <x-ui.copy-button :value="$guardian->email" what="email" :icon-only="true" />
                                    </div>
                                @endif
                                @if ($guardian->user?->pendingEmailChangeRequest)
                                    <div class="mt-1 flex flex-wrap items-center gap-1 text-xs font-medium text-amber-700">
                                        <x-ui.icon name="mail" class="h-3.5 w-3.5" />
                                        Requested: <span class="break-all">{{ $guardian->user->pendingEmailChangeRequest->new_email }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4"><x-ui.optional-value :value="$guardian->relationship_to_student" /></td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <x-ui.badge color="{{ $guardian->status === 'active' ? 'green' : 'gray' }}">{{ ucfirst($guardian->status) }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex max-w-[260px] flex-wrap gap-1.5">
                                    @forelse ($guardian->students as $student)
                                        <a href="{{ route('admin.students.show', $student) }}"
                                           title="View/Edit {{ $student->full_name }}{{ $student->section ? ' · '.$student->section->name : '' }}"
                                           class="inline-flex items-center rounded-sm bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 transition hover:bg-indigo-200 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                            {{ $student->full_name }}
                                        </a>
                                    @empty
                                        <x-ui.optional-value />
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <a href="{{ route('admin.guardians.show', $guardian) }}" class="whitespace-nowrap font-medium text-emerald-600 hover:underline">View/Edit</a>
                                    @if ($guardian->user && $guardian->user->email)
                                        <button type="button" onclick="document.getElementById('guardian-reset-password-modal-{{ $guardian->id }}').showModal()" class="whitespace-nowrap font-medium text-emerald-600 hover:underline">Reset password</button>
                                        <button type="button" onclick="document.getElementById('guardian-gmail-modal-{{ $guardian->id }}').showModal()" class="whitespace-nowrap font-medium text-sky-600 hover:underline">Reset Gmail</button>
                                    @endif
                                    <button type="button" onclick="document.getElementById('guardian-delete-modal-{{ $guardian->id }}').showModal()" class="whitespace-nowrap font-medium text-red-600 hover:underline">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="bg-white">
                            <td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500">
                                <x-ui.empty-state message="No guardian records found." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>
            </form>
            <div class="mt-4">{{ $guardians->links() }}</div>
        </x-ui.card>

        <x-ui.confirm-modal
            id="bulk-delete-guardians"
            title="Delete the selected guardian records?"
            form-id="bulk-form-guardians"
            confirm-label="Yes, delete selected"
            :countdown="5"
            warning="Only the rows checked on this page are deleted, and this cannot be undone. Linked student connections and portal accounts are removed too.">
            The checked guardian records will be removed permanently.
        </x-ui.confirm-modal>

        @foreach ($guardians as $guardian)
            @if ($guardian->user && $guardian->user->email)
                <x-ui.confirm-modal
                    id="guardian-reset-password-modal-{{ $guardian->id }}"
                    title="Send a password reset email to {{ $guardian->full_name }}?"
                    form-action="{{ route('admin.guardians.reset-password', $guardian) }}"
                    form-method="PATCH"
                    confirm-label="Yes, send reset email"
                    warning="The current password stays active until the guardian opens the email and sets a new one.">
                    A password reset link will be sent to <strong>{{ $guardian->user->email }}</strong>.
                </x-ui.confirm-modal>

                <x-ui.confirm-modal
                    id="guardian-gmail-modal-{{ $guardian->id }}"
                    title="Reset the Gmail for {{ $guardian->full_name }}?"
                    form-action="{{ route('admin.users.reset-email', $guardian->user) }}"
                    form-method="PATCH"
                    confirm-label="Reset Gmail"
                    warning="The login Gmail changes immediately and open Gmail change requests are cancelled. The guardian must verify the new address with a one-time code at the next sign-in.">
                    <x-slot:fields>
                        <div>
                            <label for="guardian-gmail-{{ $guardian->id }}" class="mb-1 block text-sm font-medium text-gray-700">New Gmail</label>
                            <input type="email" id="guardian-gmail-{{ $guardian->id }}" name="email" required maxlength="255"
                                   value="{{ old('email', $guardian->user->pendingEmailChangeRequest->new_email ?? $guardian->user->email) }}"
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <p class="mt-1 text-xs text-gray-500">Keep the current Gmail to only clear the pending request.</p>
                        </div>
                    </x-slot:fields>
                    Current Gmail: <strong class="break-all">{{ $guardian->user->email }}</strong>
                    @if ($guardian->user->pendingEmailChangeRequest)
                        <br>Requested Gmail: <strong class="break-all">{{ $guardian->user->pendingEmailChangeRequest->new_email }}</strong>
                    @endif
                </x-ui.confirm-modal>
            @endif
            <x-ui.confirm-modal
                id="guardian-delete-modal-{{ $guardian->id }}"
                title="Delete {{ $guardian->full_name }}?"
                form-action="{{ route('admin.guardians.destroy', $guardian) }}"
                form-method="DELETE"
                confirm-label="Yes, delete"
                :countdown="5">
                <x-slot:fields>
                    <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                </x-slot:fields>
                This removes the guardian record{{ $guardian->user ? ' and their portal account' : '' }}, freeing the email address for a new registration.
                @if ($guardian->students_count > 0)
                    This guardian is linked to {{ $guardian->students_count }} student(s). Deleting will remove those links too.
                @else
                    This guardian has no linked students, so this is safe to delete.
                @endif
            </x-ui.confirm-modal>
        @endforeach
    @else
        <x-ui.card>
            <h3 class="mb-4 text-base font-semibold text-gray-900">{{ $tabs[$tab] }}</h3>
            @include('admin.users._accounts-table', [
                'accounts' => $users,
                'showSections' => $tab === 'teachers',
                'tab' => $tab,
            ])
            <div class="mt-4">{{ $users->links() }}</div>
        </x-ui.card>
    @endif

    @if ($tab !== 'guardians')
        <x-ui.form-modal id="add-user-modal" title="Add User" action="{{ route('admin.users.store-account') }}" submit-label="Create" enctype="multipart/form-data">
            @include('admin.users._add_account_form', [
                'sections' => $sections,
                'defaultType' => old('account_type', $defaultAccountType),
            ])
        </x-ui.form-modal>
    @endif

    @include('partials.bulk-select')

</x-layout>
