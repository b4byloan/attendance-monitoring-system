<x-dynamic-component :component="$layout" title="Change Gmail" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Change your Gmail</h2>
            <p class="mt-1 text-sm text-gray-500">
                Confirm the change with your current Gmail, the new Gmail, and your password. A one-time password is
                then sent to the new address before anything changes.
            </p>
        </div>
        <x-ui.back-button :href="route('account-settings.edit')" label="Back to account settings" />
    </div>

    <x-ui.card title="Request details" class="mb-6">
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs uppercase text-gray-500">Current Email</dt>
                <dd class="mt-0.5 break-all font-medium text-gray-900">{{ $emailChangeRequest->current_email }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-gray-500">Requested New Email</dt>
                <dd class="mt-0.5 break-all font-medium text-gray-900">{{ $emailChangeRequest->new_email }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-gray-500">Requested On</dt>
                <dd class="mt-0.5 font-medium">{{ $emailChangeRequest->requested_at?->format('M j, Y g:i A') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-gray-500">Status</dt>
                <dd class="mt-0.5"><x-ui.badge color="amber">Waiting for verification</x-ui.badge></dd>
            </div>
        </dl>
    </x-ui.card>

    @if ($pendingEmailChange)
        <x-ui.card title="Verify the new Gmail" class="mb-6">
            <p class="text-sm text-gray-700">
                We sent a {{ \App\Services\OtpService::CODE_LENGTH }}-digit code to
                <span class="font-semibold break-all text-gray-900">{{ $pendingEmailChange }}</span>.
                Enter it below to finish the change.
            </p>

            <form method="POST" action="{{ route('account-settings.email.verify') }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-[180px] flex-1">
                    <label for="email_code" class="mb-1 block text-xs font-medium text-gray-600">Verification code</label>
                    <input id="email_code" name="email_code" type="text" inputmode="numeric" autocomplete="one-time-code"
                           maxlength="{{ \App\Services\OtpService::CODE_LENGTH }}" required
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm tracking-[0.4em] focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <x-ui.button type="submit">Verify Gmail</x-ui.button>
            </form>

            @error('email_code')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror

            <div class="mt-3 flex flex-wrap gap-4 text-sm">
                <form method="POST" action="{{ route('account-settings.email.resend') }}">
                    @csrf
                    <button type="submit" class="font-semibold text-emerald-700 hover:text-emerald-900">Resend code</button>
                </form>
                <form method="POST" action="{{ route('account-settings.email.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-gray-500 hover:text-gray-700">Cancel this request</button>
                </form>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card title="Email change form">
        <form method="POST" action="{{ route('account-settings.email.change.update', $emailChangeRequest) }}" class="space-y-4" data-page-transition>
            @csrf

            <div>
                <label for="current_email" class="mb-1 block text-sm font-medium text-gray-700">Current Email</label>
                <input type="email" id="current_email" name="current_email" value="{{ old('current_email', $user->email) }}"
                       required readonly maxlength="255"
                       class="w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600 focus:outline-none">
                <p class="mt-1 text-xs text-gray-500">The Gmail this account signs in with today.</p>
                @error('current_email')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="new_email" class="mb-1 block text-sm font-medium text-gray-700">New Email</label>
                <input type="email" id="new_email" name="new_email" value="{{ old('new_email', $emailChangeRequest->new_email) }}"
                       required maxlength="255" autocomplete="email"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                @error('new_email')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-gray-700">Password</label>
                <x-ui.password-input name="password" id="password" autocomplete="current-password" :required="true" />
                <p class="mt-1 text-xs text-gray-500">Your current password, so nobody else can move this account to another Gmail.</p>
                @error('password')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-gray-700">Confirm Password</label>
                <x-ui.password-input name="password_confirmation" id="password_confirmation" autocomplete="current-password" :required="true" />
            </div>

            <x-ui.button type="submit">Send verification code</x-ui.button>
        </form>
    </x-ui.card>

</x-dynamic-component>

