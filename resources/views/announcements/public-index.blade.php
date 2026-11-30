<x-public-layout title="Announcements" :school-settings="$schoolSettings" active="announcements">

    <section class="relative overflow-hidden bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 px-5 py-16 text-white sm:px-8 sm:py-20">
        <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-emerald-400/10 blur-3xl" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl">
            <p class="text-sm font-bold uppercase tracking-[0.2em] text-yellow-300">School Updates</p>
            <h1 class="mt-3 text-4xl font-bold sm:text-5xl">Announcements</h1>
            <p class="mt-5 max-w-2xl leading-8 text-emerald-100">
                Official updates and notices for the {{ $schoolSettings->school_name }} community.
            </p>
        </div>
    </section>

    <section class="px-5 py-14 sm:px-8 sm:py-20">
        <div class="mx-auto max-w-7xl">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">All Published Updates</p>
                    <h2 class="mt-2 text-2xl font-bold text-emerald-950">Latest from the school</h2>
                </div>
            </div>

            <div class="mt-8">
                <x-ui.announcement-browser :announcements="$announcements" />
            </div>
        </div>
    </section>

</x-public-layout>
