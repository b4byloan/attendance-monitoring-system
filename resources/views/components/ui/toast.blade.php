@props(['type' => 'info', 'message' => null, 'duration' => null])

@php
$styles = [
    'success' => ['accent' => 'border-l-green-500', 'icon' => 'bg-green-100 text-green-700', 'label' => 'text-green-700'],
    'error' => ['accent' => 'border-l-red-500', 'icon' => 'bg-red-100 text-red-700', 'label' => 'text-red-700'],
    'warning' => ['accent' => 'border-l-amber-500', 'icon' => 'bg-amber-100 text-amber-700', 'label' => 'text-amber-700'],
    'info' => ['accent' => 'border-l-blue-500', 'icon' => 'bg-blue-100 text-blue-700', 'label' => 'text-blue-700'],
];
$icons = ['success' => 'circle-check', 'error' => 'x', 'warning' => 'alert-triangle', 'info' => 'info'];
$style = $styles[$type] ?? $styles['info'];
@endphp

<div data-toast
     data-toast-type="{{ $type }}"
     @if ($duration) data-toast-duration="{{ $duration }}" @endif
     role="{{ $type === 'error' ? 'alert' : 'status' }}"
     {{ $attributes->merge(['class' => 'pointer-events-auto flex w-full max-w-lg items-start gap-3.5 rounded-xl border border-gray-200 border-l-4 bg-white px-5 py-4 shadow-2xl ring-1 ring-black/5 sm:min-w-[380px] ' . $style['accent']]) }}>
    <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $style['icon'] }}">
        <x-ui.icon :name="$icons[$type] ?? $icons['info']" class="h-5 w-5" />
    </span>

    <div class="min-w-0 flex-1 pt-0.5">
        <p class="text-sm font-bold uppercase tracking-wide {{ $style['label'] }}">{{ ucfirst($type) }}</p>
        <div data-toast-message class="mt-1 break-words text-base leading-snug text-gray-800">
            @if (is_array($message))
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($message as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            @else
                {{ $message }}
            @endif
        </div>
    </div>

    <button type="button" data-toast-close aria-label="Dismiss notification"
            class="-m-1.5 shrink-0 rounded-md p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <x-ui.icon name="x" class="h-5 w-5" />
    </button>
</div>
