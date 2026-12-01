@props([
    'id',
    'title',
    'action',
    'method' => 'POST',
    'submitLabel' => 'Save',
    'maxWidth' => 'max-w-3xl',
    'enctype' => null,
])

<dialog id="{{ $id }}" class="w-full {{ $maxWidth }} rounded-lg p-0 shadow-xl backdrop:bg-black/40">
    <div class="flex max-h-[90vh] flex-col">
        {{-- Pinned header: the close button stays visible while the form body scrolls. --}}
        <div class="flex shrink-0 items-start justify-between gap-3 border-b border-gray-100 px-6 py-4">
            <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
            <button type="button" onclick="document.getElementById('{{ $id }}').close()" aria-label="Close dialog"
                    class="-mr-2 -mt-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <x-ui.icon name="x" class="h-4 w-4" />
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
            <form method="POST" action="{{ $action }}"@if ($enctype) enctype="{{ $enctype }}"@endif>
                @csrf
                @if (strtoupper($method) !== 'POST')
                    @method($method)
                @endif

                <input type="hidden" name="_modal" value="{{ $id }}">
                <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">

                <div class="space-y-4">
                    {{ $slot }}
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button type="button" variant="secondary" onclick="document.getElementById('{{ $id }}').close()">Cancel</x-ui.button>
                    <x-ui.button type="submit">{{ $submitLabel }}</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</dialog>
