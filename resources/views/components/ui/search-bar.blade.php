@props(['sticky' => true, 'bleed' => true, 'flush' => false])

@php
    if (! $sticky) {
        $classes = 'mb-6 rounded-lg border border-gray-200 bg-white p-4 shadow-sm';
    } elseif ($bleed) {
        $classes = 'sticky top-0 z-20  mb-6 border-b border-gray-200 rounded-lg bg-white px-4 py-3 shadow-sm lg:px-8';
    } else {
        $classes = 'sticky top-0 z-20 mb-6 rounded-lg border border-gray-200 bg-white p-4 shadow-sm';
    }

    if ($sticky && $flush) {
        $classes .= ' -mt-4 lg:-mt-8';
    }
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>
