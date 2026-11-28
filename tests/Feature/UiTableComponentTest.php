<?php

use Illuminate\Support\Facades\Blade;

function renderTable(string $attributes = ''): string
{
    return Blade::render(
        '<x-ui.table '.$attributes.'><thead><tr><th>Column</th></tr></thead><tbody><tr><td>Value</td></tr></tbody></x-ui.table>'
    );
}

it('renders the shared flowbite table shell', function () {
    $html = html_entity_decode(renderTable());

    expect($html)
        ->toContain('overflow-x-auto')
        ->toContain('rounded-lg border border-gray-200 bg-white shadow-sm')
        ->toContain('[&_thead]:bg-gray-50')
        ->toContain('[&_thead]:uppercase')
        ->toContain('[&_th]:font-semibold')
        ->toContain('[&_tbody_tr:hover]:bg-gray-50')
        ->toContain('[&_td]:py-4')
        ->toContain('min-w-[720px]')
        ->toContain('text-gray-500');
});

it('lets cells wrap and keeps tables scrollable below laptop widths', function () {
    $html = html_entity_decode(renderTable());

    expect($html)
        ->toContain('[&_td]:break-words')
        ->toContain('[&_th]:whitespace-normal')
        ->toContain('lg:min-w-full');

    expect(renderTable(':fit="true"'))->toContain('min-w-[640px]')
        ->and(renderTable(':fit="true"'))->toContain('lg:min-w-full')
        ->and(renderTable())->toContain('min-w-[720px]')
        ->and(renderTable('min-width="min-w-[1200px]"'))->toContain('min-w-[1200px]');
});
