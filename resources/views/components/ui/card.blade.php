@props(['title' => null, 'padded' => true, 'tone' => 'white'])

@php
    $toneClasses = match ($tone) {
        'indigo' => 'border-indigo-100 bg-indigo-100',
        'green' => 'border-green-100 bg-green-100',
        'red' => 'border-red-100 bg-red-100',
        'emerald' => 'border-emerald-100 bg-emerald-100',
        'purple' => 'border-purple-100 bg-purple-100',
        'amber' => 'border-amber-100 bg-amber-100',
        default => 'border-gray-200 bg-white',
    };

    $classes = "rounded-lg border shadow-sm {$toneClasses}".($padded ? ' p-6' : '');
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    @if (isset($header))
        {{ $header }}
    @elseif ($title)
        <h3 class="text-base font-semibold text-gray-900 mb-4">{{ $title }}</h3>
    @endif
    {{ $slot }}
</div>
