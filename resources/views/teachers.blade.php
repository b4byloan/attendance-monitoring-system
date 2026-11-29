<x-public-layout title="Teachers" :school-settings="$schoolSettings" active="teachers">

    <section class="relative overflow-hidden bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 px-5 py-16 text-white sm:px-8 sm:py-20">
        <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-emerald-400/10 blur-3xl" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl">
            <p class="text-sm font-bold uppercase tracking-[0.2em] text-yellow-300">Our Faculty</p>
            <h1 class="mt-3 max-w-3xl text-4xl font-bold sm:text-5xl">Teachers</h1>
            <p class="mt-5 max-w-2xl leading-8 text-emerald-100">
                Meet the educators and academic personnel serving the school community.
            </p>
        </div>
    </section>

    <section class="px-5 py-14 sm:px-8 sm:py-20">
        <div class="mx-auto max-w-7xl">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Faculty Directory</p>
                    <h2 class="mt-2 text-2xl font-bold text-emerald-950">The people behind the classroom</h2>
                    <p class="mt-3 leading-7 text-slate-600">
                        Our teaching staff guide learners through daily instruction and support school attendance monitoring.
                    </p>
                </div>
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-2 self-start rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-900 sm:self-auto">
                    <x-ui.icon name="arrow-left" class="h-4 w-4" />
                    Back to home
                </a>
            </div>

            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Teacher Name', 'Position or Department'],
                    ['Teacher Name', 'Position or Department'],
                    ['Teacher Name', 'Position or Department'],
                    ['Teacher Name', 'Position or Department'],
                    ['Teacher Name', 'Position or Department'],
                    ['Teacher Name', 'Position or Department'],
                ] as $teacher)
                    <article class="group flex h-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white text-center shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
                        <div class="relative flex h-40 items-center justify-center bg-gradient-to-br from-emerald-100 via-slate-50 to-teal-100">
                            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100">
                                <x-ui.icon name="users" class="h-9 w-9" />
                            </span>
                            <span class="absolute right-4 top-4 rounded-full bg-white/80 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-emerald-800">Faculty</span>
                        </div>
                        <div class="flex flex-1 flex-col border-t border-slate-100 px-6 py-5">
                            <h3 class="text-lg font-bold text-emerald-950">{{ $teacher[0] }}</h3>
                            <p class="mt-1 text-sm font-semibold text-slate-500">{{ $teacher[1] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10 rounded-xl border border-emerald-100 bg-emerald-50 px-6 py-5 text-sm leading-7 text-emerald-900">
                <p class="font-semibold">Faculty information is managed by the school administration.</p>
                <p class="mt-1 text-emerald-800">
                    For corrections or updates to a teacher's details, please contact the school office
                    @if ($schoolSettings->school_email)
                        at <a href="mailto:{{ $schoolSettings->school_email }}" class="font-semibold underline decoration-emerald-400 underline-offset-2 hover:text-emerald-950">{{ $schoolSettings->school_email }}</a>
                    @endif.
                </p>
            </div>
        </div>
    </section>

</x-public-layout>
