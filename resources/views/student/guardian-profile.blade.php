<x-simple-layout title="Parent / Guardian Profile" :unread-count="$unreadCount" :recent-notifications="$recentNotifications">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Parent / Guardian Profile</h2>
            <p class="mt-1 text-sm text-gray-500">Read-only information for a parent or guardian linked to your account.</p>
        </div>
        <x-ui.back-button :href="route('account-settings.edit')" label="Back to account settings" />
    </div>

    <x-ui.card>
        <div class="mb-5 flex items-center gap-4">
            <x-ui.avatar :name="$guardian->full_name" size="lg" />
            <div>
                <h3 class="text-lg font-bold text-gray-900">{{ $guardian->full_name }}</h3>
                <x-ui.badge color="purple">{{ $guardian->relationship_to_student ?: 'Guardian' }}</x-ui.badge>
            </div>
        </div>

        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs uppercase text-gray-500">Phone Number</dt>
                <dd class="mt-0.5 font-medium"><x-ui.optional-value :value="$guardian->phone_number" /></dd>
            </div>
            <div>
                <dt class="text-xs uppercase text-gray-500">Email</dt>
                <dd class="mt-0.5 break-all font-medium"><x-ui.optional-value :value="$guardian->email" /></dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs uppercase text-gray-500">Address</dt>
                <dd class="mt-0.5 font-medium"><x-ui.optional-value :value="$guardian->address" /></dd>
            </div>
        </dl>
    </x-ui.card>

</x-simple-layout>
