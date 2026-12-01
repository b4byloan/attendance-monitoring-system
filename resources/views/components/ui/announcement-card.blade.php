@props(['announcement', 'preview' => true])

@php
    $user = auth()->user();

    $readMoreUrl = match (true) {
        $user?->isStudent() => route('student.announcements'),
        $user?->isParent() => route('parent.announcements'),
        default => route('announcements.index'),
    };

    $hasImage = filled($announcement->image_path);
    $showFullImage = ! $preview && $hasImage;
    $showThumbnail = $preview && $hasImage;
    $isNew = $announcement->isNewFor($user);
@endphp

<article @class([
    'flex h-full flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md',
    'ring-2 ring-red-200/70' => $isNew,
])>
    {{-- Full "View All" cards show the image at its own proportions and the
         card's full width; dashboard previews use a compact thumbnail below. --}}
    @if ($showFullImage)
        <x-ui.announcement-image :announcement="$announcement" variant="full" class="mb-4" />
    @endif

    <div class="flex items-start gap-3">
        @if ($showThumbnail)
            <x-ui.announcement-image :announcement="$announcement" variant="thumb" />
        @else
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                <x-ui.icon name="megaphone" class="h-5 w-5" />
            </span>
        @endif

        <div class="min-w-0 flex-1">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                {{ $announcement->isSchoolWide() ? 'School-wide' : ($announcement->section->name ?? 'Section') }}
                <span aria-hidden="true">·</span>
                {{ $announcement->publish_date?->format('M j, Y') ?? '—' }}
            </p>

            <h3 class="mt-1.5 break-words text-base font-semibold leading-snug text-gray-900">{{ $announcement->title }}</h3>
        </div>

        <div class="flex shrink-0 flex-col items-end gap-1.5">
            @if ($isNew)
                <x-ui.badge color="red" data-announcement-new>New</x-ui.badge>
            @endif

            @if ($announcement->is_pinned)
                <x-ui.badge color="amber">
                    <span class="inline-flex items-center gap-1">
                        <x-ui.icon name="pin" class="h-3 w-3" />
                        Pinned
                    </span>
                </x-ui.badge>
            @endif
        </div>
    </div>

    <p @class([
        'mt-3 flex-1 whitespace-pre-line text-sm leading-relaxed text-gray-600',
        'line-clamp-4' => $preview,
    ])>{{ $announcement->description }}</p>

    @if ($preview)
        <div class="mt-4 border-t border-gray-100 pt-3 text-xs font-medium">
            <a href="{{ $readMoreUrl }}" class="text-emerald-700 hover:underline">
                Read full announcement
            </a>
        </div>
    @endif
</article>

