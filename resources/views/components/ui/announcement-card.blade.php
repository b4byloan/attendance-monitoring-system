@props(['announcement', 'preview' => true])

<article class="flex h-full flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md">
    <div class="flex items-start justify-between gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
            <x-ui.icon name="megaphone" class="h-5 w-5" />
        </span>

        @if ($announcement->is_pinned)
            <x-ui.badge color="amber">
                <span class="inline-flex items-center gap-1">
                    <x-ui.icon name="pin" class="h-3 w-3" />
                    Pinned
                </span>
            </x-ui.badge>
        @endif
    </div>

    <p class="mt-4 text-xs font-medium uppercase tracking-wide text-gray-500">
        {{ $announcement->isSchoolWide() ? 'School-wide' : ($announcement->section->name ?? 'Section') }}
        <span aria-hidden="true">·</span>
        {{ $announcement->publish_date?->format('M j, Y') ?? '—' }}
    </p>

    <h3 class="mt-1.5 text-base font-semibold leading-snug text-gray-900">{{ $announcement->title }}</h3>

    <p @class([
        'mt-2 flex-1 whitespace-pre-line text-sm leading-relaxed text-gray-600',
        'line-clamp-4' => $preview,
    ])>{{ $announcement->description }}</p>

    @if ($preview)
        <div class="mt-4 border-t border-gray-100 pt-3 text-xs font-medium">
            <a href="{{ auth()->user()?->isStudent() ? route('student.announcements') : route('parent.announcements') }}"
               class="text-emerald-700 hover:underline">
                Read full announcement
            </a>
        </div>
    @endif
</article>
