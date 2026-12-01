@php
    $roleColors = [
        'admin' => 'indigo',
        'sub_admin' => 'green',
        'teacher' => 'green',
        'guard' => 'amber',
        'parent' => 'purple',
        'student' => 'gray',
    ];
    $showSections = $showSections ?? false;
    $bulkTab = $tab ?? 'admin';
    $bulkFormId = 'bulk-accounts-'.$bulkTab;
    $bulkModalId = 'bulk-delete-accounts-'.$bulkTab;
    $bulkLabel = [
        'admin' => 'admin accounts',
        'teachers' => 'teacher accounts',
        'guard' => 'guard accounts',
    ][$bulkTab] ?? 'accounts';
@endphp

<form method="POST" action="{{ route('admin.users.bulk-destroy') }}" id="{{ $bulkFormId }}" data-bulk-form>
    @csrf
    @method('DELETE')
    <input type="hidden" name="tab" value="{{ $bulkTab }}">

    <x-ui.bulk-toolbar :modal-id="$bulkModalId" />

<x-ui.table :fit="true">
    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-700">
        <tr>
            <th scope="col" class="w-10 px-4 py-3 text-left font-semibold">
                <input type="checkbox" data-bulk-check-all aria-label="Select all {{ $bulkLabel }}"
                       class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
            </th>
            <th scope="col" class="w-12 px-4 py-3 text-left font-semibold">#</th>
            <x-ui.sortable-th column="name" label="Name" class="font-semibold" />
            <x-ui.sortable-th column="email" label="Email" class="font-semibold" />
            <x-ui.sortable-th column="role" label="Role" class="font-semibold" />
            @if ($showSections)
                <th scope="col" class="px-4 py-3 text-left font-semibold">Assigned Sections</th>
            @endif
            <x-ui.sortable-th column="status" label="Status" class="font-semibold" />
            <x-ui.sortable-th column="last_login" label="Last Login" class="font-semibold" />
            <th scope="col" class="px-4 py-3 text-left font-semibold">Actions</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-200 bg-white">
        @forelse ($accounts as $account)
            <tr class="bg-white transition-colors hover:bg-gray-50">
                <td class="px-4 py-4">
                    <input type="checkbox" name="ids[]" value="{{ $account->id }}" data-bulk-checkbox
                           aria-label="Select {{ $account->name }}"
                           class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                </td>
                <td class="px-4 py-4 text-sm font-medium text-gray-500">{{ $accounts->firstItem() + $loop->index }}</td>
                <td class="px-4 py-4">
                    <div class="flex items-center gap-3">
                        <x-ui.avatar :name="$account->name" :photo="$account->photo_path" size="xs" />
                        <span class="min-w-0 break-words font-semibold text-gray-900">{{ $account->name }}</span>
                    </div>
                </td>
                <td class="px-4 py-4">
                    <span class="flex flex-wrap items-center gap-2 break-all text-sm text-gray-500">
                        {{ $account->email }}
                        <x-ui.copy-button :value="$account->email" what="email" :icon-only="true" />
                    </span>
                    @if ($account->pendingEmailChangeRequest)
                        <span class="mt-1 flex flex-wrap items-center gap-1 text-xs font-medium text-amber-700">
                            <x-ui.icon name="mail" class="h-3.5 w-3.5" />
                            Requested: <span class="break-all">{{ $account->pendingEmailChangeRequest->new_email }}</span>
                        </span>
                    @endif
                </td>
                <td class="px-4 py-4">
                    <x-ui.badge color="{{ $roleColors[$account->role] ?? 'gray' }}">{{ $account->roleLabel() }}</x-ui.badge>
                </td>
                @if ($showSections)
                    <td class="px-4 py-4">
                        <div class="flex max-w-[240px] flex-wrap gap-1.5">
                            @forelse ($account->sections as $section)
                                <a href="{{ route('admin.sections.show', $section) }}"
                                   title="View section {{ $section->name }}"
                                   class="inline-flex items-center rounded-sm bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 transition hover:bg-indigo-200 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                    {{ $section->name }}
                                </a>
                            @empty
                                <x-ui.optional-value />
                            @endforelse
                        </div>
                    </td>
                @endif
                <td class="px-4 py-4 whitespace-nowrap">
                    <x-ui.badge color="{{ $account->is_active ? 'green' : 'gray' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                </td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">{{ $account->last_login_at?->format('M j, Y h:i A') ?? 'Never' }}</td>
                <td class="px-4 py-4 text-sm">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <a href="{{ route('admin.users.edit', $account) }}" class="whitespace-nowrap font-medium text-emerald-600 hover:underline">
                            Edit
                        </a>
                        <button type="button" onclick="document.getElementById('account-reset-modal-{{ $account->id }}').showModal()" class="whitespace-nowrap font-medium text-emerald-600 hover:underline">
                            Reset password
                        </button>
                        <button type="button" onclick="document.getElementById('account-gmail-modal-{{ $account->id }}').showModal()" class="whitespace-nowrap font-medium text-sky-600 hover:underline">
                            Reset Gmail
                        </button>
                        @if ($account->id !== auth()->id())
                            <button type="button" onclick="document.getElementById('account-status-modal-{{ $account->id }}').showModal()" class="whitespace-nowrap font-medium text-amber-600 hover:underline">
                                {{ $account->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                            <button type="button" onclick="document.getElementById('account-delete-modal-{{ $account->id }}').showModal()" class="whitespace-nowrap font-medium text-red-600 hover:underline">Delete</button>
                        @else
                            <span class="whitespace-nowrap text-xs text-gray-400">(you)</span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr class="bg-white">
                <td colspan="{{ $showSections ? 9 : 8 }}" class="px-4 py-6 text-center text-sm text-gray-500">
                    <x-ui.empty-state message="No accounts found." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-ui.table>
</form>

<x-ui.confirm-modal
    id="{{ $bulkModalId }}"
    title="Delete the selected {{ $bulkLabel }}?"
    form-id="{{ $bulkFormId }}"
    confirm-label="Yes, delete selected"
    :countdown="5"
    warning="Only the rows checked on this page are deleted, and this cannot be undone. Your own account, the last remaining Admin, and records that cannot be deleted are skipped and reported.">
    The checked {{ $bulkLabel }} will be removed permanently.
</x-ui.confirm-modal>

@foreach ($accounts as $account)
    @if ($account->role === 'admin')
        <x-ui.confirm-modal
            id="account-reset-modal-{{ $account->id }}"
            title="Set a new password for {{ $account->name }}?"
            form-action="{{ route('admin.users.set-password', $account) }}"
            form-method="PATCH"
            confirm-label="Set password"
            warning="The new password takes effect immediately. Share it with the admin through a secure channel.">
            <x-slot:fields>
                <div>
                    <label for="new-password-{{ $account->id }}" class="mb-1 block text-sm font-medium text-gray-700">New Password</label>
                    <x-ui.password-input name="password" id="new-password-{{ $account->id }}" />
                    <p class="mt-1 text-xs text-gray-500">At least 8 characters.</p>
                </div>
                <div>
                    <label for="new-password-confirmation-{{ $account->id }}" class="mb-1 block text-sm font-medium text-gray-700">Confirm New Password</label>
                    <x-ui.password-input name="password_confirmation" id="new-password-confirmation-{{ $account->id }}" />
                </div>
            </x-slot:fields>
            Enter the new password for this admin account.
        </x-ui.confirm-modal>
    @else
        <x-ui.confirm-modal
            id="account-reset-modal-{{ $account->id }}"
            title="Send a password reset email to {{ $account->name }}?"
            form-action="{{ route('admin.users.reset-password', $account) }}"
            form-method="PATCH"
            confirm-label="Yes, send reset email"
            warning="The current password stays active until the user opens the email and sets a new one.">
            A password reset link will be sent to <strong>{{ $account->email }}</strong>.
        </x-ui.confirm-modal>
    @endif

    <x-ui.confirm-modal
        id="account-gmail-modal-{{ $account->id }}"
        title="Reset the Gmail for {{ $account->name }}?"
        form-action="{{ route('admin.users.reset-email', $account) }}"
        form-method="PATCH"
        confirm-label="Reset Gmail"
        warning="The login Gmail changes immediately and open Gmail change requests are cancelled. The account must verify the new address with a one-time code at the next sign-in.">
        <x-slot:fields>
            <div>
                <label for="account-gmail-{{ $account->id }}" class="mb-1 block text-sm font-medium text-gray-700">New Gmail</label>
                <input type="email" id="account-gmail-{{ $account->id }}" name="email" required maxlength="255"
                       value="{{ old('email', $account->pendingEmailChangeRequest->new_email ?? $account->email) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <p class="mt-1 text-xs text-gray-500">Keep the current Gmail to only clear the pending request.</p>
            </div>
        </x-slot:fields>
        Current Gmail: <strong class="break-all">{{ $account->email }}</strong>
        @if ($account->pendingEmailChangeRequest)
            <br>Requested Gmail: <strong class="break-all">{{ $account->pendingEmailChangeRequest->new_email }}</strong>
        @endif
    </x-ui.confirm-modal>


    @if ($account->id !== auth()->id())
        <x-ui.confirm-modal
            id="account-status-modal-{{ $account->id }}"
            title="{{ $account->is_active ? 'Deactivate' : 'Activate' }} {{ $account->name }}?"
            form-action="{{ route('admin.users.toggle-status', $account) }}"
            form-method="PATCH"
            confirm-label="{{ $account->is_active ? 'Yes, deactivate' : 'Yes, activate' }}"
            warning="{{ $account->is_active ? 'The account is blocked from signing in immediately.' : 'The account can sign in again immediately.' }}">
            This changes the account status right away.
        </x-ui.confirm-modal>

        <x-ui.confirm-modal
            id="account-delete-modal-{{ $account->id }}"
            title="Delete {{ $account->name }}?"
            form-action="{{ route('admin.users.destroy', $account) }}"
            form-method="DELETE"
            confirm-label="Yes, delete"
            :countdown="5">
            <x-slot:fields>
                <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
            </x-slot:fields>
            This permanently removes the account. The last remaining Admin cannot be deleted.
        </x-ui.confirm-modal>
    @endif
@endforeach
