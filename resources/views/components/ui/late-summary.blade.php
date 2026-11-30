@props(['student', 'count' => null, 'threshold' => 3])

@php
    $lateCount = (int) ($count ?? $student->late_count);
    $threshold = max(0, (int) $threshold);
    $flagged = $threshold > 0 && $lateCount >= $threshold;
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2 text-xs']) }} data-late-summary>
    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 font-semibold text-gray-700">
        <x-ui.icon name="flag" class="h-3 w-3" />
        {{ $lateCount }} late {{ Str::plural('check-in', $lateCount) }}
    </span>

    <span class="text-gray-500">Flag at {{ $threshold }}</span>

    @if ($flagged)
        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 font-semibold text-amber-800" data-late-flag="1">
            <x-ui.icon name="alert-triangle" class="h-3 w-3" />
            Late threshold reached
        </span>
    @endif
</div>
