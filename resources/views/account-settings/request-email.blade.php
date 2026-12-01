<x-dynamic-component :component="$layout" title="Request Gmail Change" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Request for email changing</h2>
            <p class="mt-1 text-sm text-gray-500">Ask the school office to change the Gmail you use to sign in.</p>
        </div>
        <x-ui.back-button :href="route('account-settings.edit')" label="Back to account settings" />
    </div>

    <x-ui.card title="Gmail on this account" class="mb-6">
        <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-gray-900">
            <span class="break-all">{{ $user->email }}</span>
            <x-ui.copy-button :value="$user->email" what="email" :icon-only="true" />
        </p>
        <p class="mt-2 text-xs text-gray-500">
            The confirmation link is emailed to this address, so make sure you can still open it. If you can no longer
            access it, ask the school office to reset your Gmail for you.
        </p>
    </x-ui.card>

    @if ($pendingRequest)
        <x-ui.card title="Request already waiting" class="mb-6">
            <p class="text-sm text-gray-700">
                A Gmail change request to
                <span class="font-semibold break-all text-gray-900">{{ $pendingRequest->new_email }}</span>
                is still open. Open the change form from the confirmation email, or submit a new Gmail below to replace it.
            </p>
            <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                <a href="{{ route('account-settings.email.change', $pendingRequest) }}"
                   class="font-semibold text-emerald-700 hover:text-emerald-900">Open change form</a>
                <form method="POST" action="{{ route('account-settings.email.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-gray-500 hover:text-gray-700">Cancel request</button>
                </form>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card title="New Gmail">
        <form method="POST" action="{{ route('account-settings.email.request.store') }}" class="space-y-4" data-page-transition>
            @csrf

            <div>
                <label for="new_email" class="mb-1 block text-sm font-medium text-gray-700">New Gmail</label>
                <input type="email" id="new_email" name="new_email" value="{{ old('new_email', $pendingRequest->new_email ?? '') }}"
                       required maxlength="255" autocomplete="email" placeholder="yourname@gmail.com"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                @error('new_email')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>

            <ul class="list-disc space-y-1 pl-5 text-xs text-gray-500">
                <li>The school office is notified as soon as you submit the request.</li>
                <li>We email a "Request for email changing" message to your current Gmail with a button that opens the change form.</li>
                <li>The form asks for your current Gmail, the new Gmail, your password, and the password confirmation.</li>
                <li>A one-time password is then sent to the new Gmail. Your login Gmail only changes after that code is verified.</li>
            </ul>

            <x-ui.button type="submit">Send request</x-ui.button>
        </form>
    </x-ui.card>

</x-dynamic-component>
