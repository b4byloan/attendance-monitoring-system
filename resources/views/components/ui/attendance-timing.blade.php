@props(['record'])

@php
    $label = $record->timingLabel();
    $kind = $record->is_late ? 'late' : ($record->early_out ? 'early_out' : ($record->after_cutoff ? 'after_cutoff' : null));
    $color = ['late' => 'amber', 'early_out' => 'blue', 'after_cutoff' => 'gray'][$kind] ?? 'gray';
@endphp

@if ($kind)
    <x-ui.badge :color="$color" data-timing="{{ $kind }}">
        <span class="inline-flex items-center gap-1">
            <x-ui.icon :name="$kind === 'late' ? 'alert-triangle' : 'calendar'" class="h-3 w-3" />
            {{ $label }}
        </span>
    </x-ui.badge>
@elseif ($record->type === 'check_in')
    <span class="text-xs text-gray-400" data-timing="on_time">On time</span>
@else
    <span class="text-xs text-gray-400">—</span>
@endif
