<x-dynamic-component :component="$layout" title="Account Settings" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Account Settings</h2>
            <p class="mt-1 text-sm text-gray-500">Manage the details you use to sign in. Changes only affect your own account.</p>
        </div>
        <x-ui.back-button :href="route($user->dashboardRoute())" label="Back to dashboard" />
    </div>

    <x-ui.card title="Information" class="mb-6">
        <div class="mb-4 flex items-center gap-4">
            <x-ui.avatar :name="$user->name" size="lg" />
            <div>
                <p class="text-base font-semibold text-gray-900">{{ $student->full_name ?? $user->name }}</p>
                <p class="text-sm text-gray-500">{{ $user->roleLabel() }}</p>
            </div>
        </div>
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs uppercase text-gray-500">Role</dt>
                <dd class="mt-0.5 font-medium">{{ $user->roleLabel() }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-gray-500">Login Email</dt>
                <dd class="mt-0.5 flex flex-wrap items-center gap-2 font-medium">
                    {{ $user->email }}
                    <x-ui.copy-button :value="$user->email" what="email" :icon-only="true" />
                </dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-gray-500">Account Created</dt>
                <dd class="mt-0.5 font-medium">{{ $user->created_at?->format('M j, Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-gray-500">Last Login</dt>
                <dd class="mt-0.5 font-medium">{{ $user->last_login_at?->format('M j, Y g:i A') ?? '—' }}</dd>
            </div>

            @if ($student)
                <div>
                    <dt class="text-xs uppercase text-gray-500">Full Name</dt>
                    <dd class="mt-0.5 font-medium">{{ $student->full_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase text-gray-500">LRN</dt>
                    <dd class="mt-0.5 flex flex-wrap items-center gap-2">
                        <span class="font-mono font-medium">{{ $student->lrn }}</span>
                        <x-ui.copy-button :value="$student->lrn" what="LRN" :icon-only="true" />
                    </dd>
                </div>
                <div>
                    <dt class="text-xs uppercase text-gray-500">Status</dt>
                    <dd class="mt-0.5">
                        <x-ui.badge color="{{ $student->status === 'active' ? 'green' : 'gray' }}">
                            {{ ucfirst($student->status) }}
                        </x-ui.badge>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs uppercase text-gray-500">Grade Level</dt>
                    <dd class="mt-0.5 font-medium">{{ $student->section->grade_level ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase text-gray-500">Section</dt>
                    <dd class="mt-0.5 font-medium">{{ $student->section->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase text-gray-500">Adviser</dt>
                    <dd class="mt-0.5 font-medium">{{ $student->section->adviser->name ?? '—' }}</dd>
                </div>
            @endif
        </dl>
    </x-ui.card>

    <x-ui.card title="Personal Information">
        <form method="POST" action="{{ route('account-settings.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="mb-1 block text-sm font-medium text-gray-700">Name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                @if ($user->isAdmin())
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <p class="mt-1 text-xs text-gray-500">Changing this address emails a verification code to the new address. Your login email only changes after you enter that code.</p>
                @else
                    <input type="email" id="email" value="{{ $user->email }}" readonly disabled
                           class="w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500">
                    <p class="mt-1 text-xs text-gray-500">Your email address is used to sign in and cannot be changed here. Contact an administrator if it needs to be updated.</p>
                @endif
            </div>

            <hr class="border-gray-100">
            <p class="text-sm text-gray-500">Leave the password fields blank to keep your current password.</p>

            <div>
                <label for="new_password" class="mb-1 block text-sm font-medium text-gray-700">New Password</label>
                <x-ui.password-input name="new_password" id="new_password" />
                <p class="mt-1 text-xs text-gray-500">Use at least 8 characters with uppercase and lowercase letters, a number, and a special character.</p>
            </div>

            <div>
                <label for="new_password_confirmation" class="mb-1 block text-sm font-medium text-gray-700">Confirm New Password</label>
                <x-ui.password-input name="new_password_confirmation" id="new_password_confirmation" />
            </div>

            <x-ui.button type="submit">Save Changes</x-ui.button>
        </form>
    </x-ui.card>

    @if ($user->isAdmin() && $pendingEmailChange)
        <x-ui.card title="Verify your new email" class="mt-6">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                    <x-ui.icon name="mail" class="h-4 w-4" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm text-gray-700">
                        We sent a {{ \App\Services\OtpService::CODE_LENGTH }}-digit code to
                        <span class="font-semibold text-gray-900 break-all">{{ $pendingEmailChange }}</span>.
                        Enter it below to finish changing your login email.
                    </p>

                    <form method="POST" action="{{ route('account-settings.email.verify') }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <div class="min-w-[180px] flex-1">
                            <label for="email_code" class="mb-1 block text-xs font-medium text-gray-600">Verification code</label>
                            <input id="email_code" name="email_code" type="text" inputmode="numeric" autocomplete="one-time-code"
                                   maxlength="{{ \App\Services\OtpService::CODE_LENGTH }}" required
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm tracking-[0.4em] focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <x-ui.button type="submit">Verify email</x-ui.button>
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
                            <button type="submit" class="text-gray-500 hover:text-gray-700">Cancel email change</button>
                        </form>
                    </div>
                </div>
            </div>
        </x-ui.card>
    @endif

</x-dynamic-component>
