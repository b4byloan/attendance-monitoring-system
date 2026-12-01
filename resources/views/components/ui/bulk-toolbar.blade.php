@props(['modalId', 'label' => 'Delete Selected'])

<div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-sm" data-bulk-toolbar>
    <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700">
        <input type="checkbox" data-bulk-check-all
               class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
        Select all on this page
    </label>

    <div class="flex flex-wrap items-center gap-3">
        <span class="text-sm text-gray-500"><span data-bulk-count>0</span> selected</span>
        <x-ui.button type="button" variant="danger" size="sm" disabled data-bulk-delete data-bulk-modal="{{ $modalId }}">
            <x-ui.icon name="trash" class="h-4 w-4" /> {{ $label }}
        </x-ui.button>
    </div>
</div>
