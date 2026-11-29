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
        <div class="mx-auto max-w-5xl">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">All Published Updates</p>
                    <h2 class="mt-2 text-2xl font-bold text-emerald-950">Latest from the school</h2>
                </div>
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-2 self-start rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-900 sm:self-auto">
                    <x-ui.icon name="arrow-left" class="h-4 w-4" />
                    Back to home
                </a>
            </div>

            <div class="mt-8 space-y-5">
                @forelse ($announcements as $announcement)
                    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div @class([
                            'h-1.5 w-full',
                            'bg-yellow-400' => $announcement->is_pinned,
                            'bg-emerald-700' => ! $announcement->is_pinned,
                        ])></div>
                        <div class="p-6 sm:p-8">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <h2 class="text-2xl font-bold leading-snug text-emerald-950">{{ $announcement->title }}</h2>
                                @if ($announcement->is_pinned)
                                    <span class="rounded-full bg-yellow-100 px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-yellow-800">
                                        Pinned
                                    </span>
                                @endif
                            </div>
                            <p class="mt-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                                {{ $announcement->publish_date->format('F j, Y') }}
                                @if ($announcement->expiration_date)
                                    <span aria-hidden="true">&middot;</span>
                                    Valid until {{ $announcement->expiration_date->format('F j, Y') }}
                                @endif
                            </p>
                            <div class="mt-5 max-w-4xl whitespace-pre-line leading-8 text-slate-700">
                                {{ $announcement->description }}
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-slate-200 bg-white px-6 py-10 text-center text-slate-600 shadow-sm">
                        There are no active announcements at this time.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

</x-public-layout>
