<x-public-layout title="School History" :school-settings="$schoolSettings" active="history">

    <section class="relative overflow-hidden bg-emerald-950 bg-cover bg-center px-5 py-16 text-white sm:px-8 sm:py-20"
             style="background-image: url('{{ asset('images/auth/learning.jpg') }}');">
        <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/95 via-emerald-950/80 to-emerald-900/65" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-emerald-400/10 blur-3xl" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl">
            <p class="text-sm font-bold uppercase tracking-[0.2em] text-yellow-300">Our Story</p>
            <h1 class="mt-3 max-w-3xl text-4xl font-bold sm:text-5xl">History of the School</h1>
            <p class="mt-5 max-w-2xl leading-8 text-emerald-100">
                The milestones, growth, and community that shaped {{ $schoolSettings->school_name }}.
            </p>
        </div>
    </section>

    <section class="px-5 py-14 sm:px-8 sm:py-20">
        <div class="mx-auto grid max-w-7xl gap-8 lg:grid-cols-[1.4fr_.6fr] lg:items-start">
            <div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm sm:p-10">
                <div class="space-y-8 leading-8 text-slate-600">
                    <div>
                        <h2 class="text-xl font-bold text-emerald-950">Founded on community support</h2>
                        <p class="mt-3">
                            Add the school's founding story and the background of its establishment here.
                        </p>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-emerald-950">Growing through the years</h2>
                        <p class="mt-3">
                            Add important milestones, achievements, growth, and developments across the years here.
                        </p>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-emerald-950">A continuing legacy</h2>
                        <p class="mt-3">
                            Add a closing statement describing the school's legacy and continuing commitment to its learners and community.
                        </p>
                    </div>
                </div>
            </div>

            <aside class="rounded-xl border border-emerald-100 bg-emerald-50 p-6 lg:sticky lg:top-24">
                <h2 class="text-sm font-bold uppercase tracking-widest text-emerald-800">School at a glance</h2>
                <dl class="mt-5 space-y-4 text-sm">
                    <div>
                        <dt class="font-semibold uppercase tracking-wide text-emerald-700">School Name</dt>
                        <dd class="mt-1 font-medium text-emerald-950">{{ $schoolSettings->school_name }}</dd>
                    </div>
                    @if ($schoolSettings->academic_year)
                        <div>
                            <dt class="font-semibold uppercase tracking-wide text-emerald-700">Academic Year</dt>
                            <dd class="mt-1 font-medium text-emerald-950">{{ $schoolSettings->academic_year }}</dd>
                        </div>
                    @endif
                    @if ($schoolSettings->principal_name)
                        <div>
                            <dt class="font-semibold uppercase tracking-wide text-emerald-700">School Head</dt>
                            <dd class="mt-1 font-medium text-emerald-950">{{ $schoolSettings->principal_name }}</dd>
                        </div>
                    @endif
                    @if ($schoolSettings->school_address)
                        <div>
                            <dt class="font-semibold uppercase tracking-wide text-emerald-700">Address</dt>
                            <dd class="mt-1 leading-6 text-emerald-950">{{ $schoolSettings->school_address }}</dd>
                        </div>
                    @endif
                </dl>
                <a href="{{ route('home') }}"
                   class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 transition hover:text-emerald-950 hover:underline">
                    <x-ui.icon name="arrow-left" class="h-4 w-4" />
                    Back to home
                </a>
            </aside>
        </div>
    </section>

</x-public-layout>
