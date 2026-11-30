@props(['announcement', 'variant' => 'thumb', 'size' => null])

@php
    $path = $announcement->image_path ?? null;

    // "thumb" is a small, square-cropped preview for dashboard widgets and the
    // compact index in the split-view browser. "full" keeps the image's own
    // proportions at the card's full width so nothing is cropped or squashed.
    $thumbClasses = match ($size) {
        'sm' => 'h-11 w-11 shrink-0 rounded-md border border-gray-200 object-cover',
        'xs' => 'h-10 w-10 shrink-0 rounded-md border border-gray-200 object-cover',
        default => 'h-14 w-14 shrink-0 rounded-lg border border-gray-200 object-cover',
    };

    $classes = $variant === 'full'
        ? 'block h-auto w-full max-w-full rounded-lg border border-gray-200 bg-gray-50 object-contain'
        : $thumbClasses;
@endphp

@if (filled($path))
    <img src="{{ asset('storage/'.$path) }}" alt="" loading="lazy"
         data-announcement-image="{{ $variant }}"
         {{ $attributes->merge(['class' => $classes]) }}>
@endif
