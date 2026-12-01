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
            <x-ui.avatar :name="$user->name" :photo="$user->photo_path" size="lg" />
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
            @if ($user->isStudent())
                <div class="sm:col-span-2">
                    <dt class="text-xs uppercase text-gray-500">Linked Parents / Guardians</dt>
                    <dd class="mt-1 flex flex-wrap gap-2">
                        @forelse ($linkedGuardians as $linkedGuardian)
                            <a href="{{ route('student.guardians.profile', $linkedGuardian) }}"
                               class="inline-flex items-center gap-2 rounded-full bg-purple-100 px-3 py-1 text-xs font-medium text-purple-800 transition hover:bg-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500">
                                {{ $linkedGuardian->full_name }}
                                @if ($linkedGuardian->relationship_to_student)
                                    <span class="border-l border-purple-200 pl-2">{{ $linkedGuardian->relationship_to_student }}</span>
                                @endif
                            </a>
                        @empty
                            <span class="text-sm text-gray-500">No parents or guardians are linked yet.</span>
                        @endforelse
                    </dd>
                </div>
            @elseif ($user->isParent())
                <div class="sm:col-span-2">
                    <dt class="text-xs uppercase text-gray-500">Linked Students</dt>
                    <dd class="mt-1 flex flex-wrap gap-2">
                        @forelse ($linkedStudents as $linkedStudent)
                            <a href="{{ route('parent.students.profile', $linkedStudent) }}"
                               class="inline-flex flex-col rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-2 text-sm transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                <span class="font-medium text-emerald-900">{{ $linkedStudent->full_name }}</span>
                                <span class="text-xs text-emerald-700">
                                    {{ $linkedStudent->section->grade_level ?? '—' }} · {{ $linkedStudent->section->name ?? 'No section' }}
                                </span>
                            </a>
                        @empty
                            <span class="text-sm text-gray-500">No students are linked yet.</span>
                        @endforelse
                    </dd>
                </div>
            @endif
        </dl>
    </x-ui.card>

    @if ($user->isTeachingStaff())
        <x-ui.card title="Profile Picture" class="mb-6">
            <div class="flex flex-wrap items-start gap-5">
                <x-ui.avatar :name="$user->name" :photo="$user->photo_path" size="lg" />

                <form method="POST" action="{{ route('account-settings.photo.update') }}" enctype="multipart/form-data"
                      class="min-w-0 flex-1 space-y-2">
                    @csrf
                    <label for="photo" class="block text-sm font-medium text-gray-700">Upload a new picture</label>
                    <input type="file" id="photo" name="photo" accept="image/*" required
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-emerald-700">
                    <p class="text-xs text-gray-500">
                        JPG, PNG, or WebP up to 5 MB. The picture replaces your current one and appears in your header
                        and on the public Teachers page.
                    </p>
                    @error('photo')<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    <x-ui.button type="submit" size="sm">Save picture</x-ui.button>
                </form>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card title="Personal Information">
        <form method="POST" action="{{ route('account-settings.update') }}" class="space-y-4" data-page-transition>
            @csrf
            @method('PUT')

            @if ($user->isStudent() || $user->isParent())
                <p class="text-xs text-gray-500">
                    These names are saved in uppercase on your {{ $user->isStudent() ? 'student' : 'guardian' }} record and stay in sync with the admin dashboard.
                </p>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="first_name" class="mb-1 block text-sm font-medium text-gray-700">First Name</label>
                        <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $firstName) }}"
                               required maxlength="255" autocomplete="given-name"
                               data-uppercase autocapitalize="characters"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        @error('first_name')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="middle_name" class="mb-1 block text-sm font-medium text-gray-700">Middle Name</label>
                        <input type="text" id="middle_name" name="middle_name" value="{{ old('middle_name', $middleName) }}"
                               maxlength="255" autocomplete="additional-name"
                               data-uppercase autocapitalize="characters"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        @error('middle_name')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="last_name" class="mb-1 block text-sm font-medium text-gray-700">Last Name</label>
                        <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $lastName) }}"
                               required maxlength="255" autocomplete="family-name"
                               data-uppercase autocapitalize="characters"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        @error('last_name')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            @else
                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-gray-700">Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            @endif

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                @if ($user->isAdmin())
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <p class="mt-1 text-xs text-gray-500">Changing this address emails a verification code to the new address. Your login email only changes after you enter that code.</p>
                @else
                    <input type="email" id="email" value="{{ $user->email }}" readonly disabled
                           class="w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500">
                    @if ($user->isStudent() || $user->isParent())
                        <p class="mt-1 text-xs text-gray-500">
                            Your Gmail is used to sign in and cannot be changed here —
                            <a href="{{ route('account-settings.email.request') }}"
                               class="font-semibold text-emerald-700 underline decoration-emerald-300 underline-offset-2 hover:text-emerald-900">or request here</a>.
                        </p>
                    @else
                        <p class="mt-1 text-xs text-gray-500">Your email address is used to sign in and cannot be changed here. Contact an administrator if it needs to be updated.</p>
                    @endif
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

    @if ($pendingEmailChangeRequest)
        <x-ui.card title="Gmail change request" class="mt-6">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 text-sky-700">
                    <x-ui.icon name="mail" class="h-4 w-4" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm text-gray-700">
                        You asked to change your login Gmail to
                        <span class="font-semibold break-all text-gray-900">{{ $pendingEmailChangeRequest->new_email }}</span>.
                        Open the change form to confirm it with your password and the code sent to the new address.
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        Requested {{ $pendingEmailChangeRequest->requested_at?->diffForHumans() ?? 'just now' }}. The school
                        office has also been notified.
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                        <a href="{{ route('account-settings.email.change', $pendingEmailChangeRequest) }}"
                           class="font-semibold text-emerald-700 hover:text-emerald-900">Open change form</a>
                        <form method="POST" action="{{ route('account-settings.email.cancel') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-gray-500 hover:text-gray-700">Cancel request</button>
                        </form>
                    </div>
                </div>
            </div>
        </x-ui.card>
    @endif

    @if ($pendingEmailChange)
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
