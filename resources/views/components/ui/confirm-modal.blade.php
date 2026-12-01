@props([
    'id',
    'title' => 'Are you sure?',
    'formAction' => null,
    'formMethod' => 'POST',
    'formId' => null,
    'confirmLabel' => 'Confirm',
    'cancelLabel' => 'Cancel',
    'confirmPhrase' => null,
    'warning' => 'This action cannot be undone.',
    'countdown' => 0,
])

@php
    $countdown = max(0, (int) $countdown);
@endphp

<dialog id="{{ $id }}" data-confirm-countdown="{{ $countdown }}" {{ $attributes->merge(['class' => 'w-full max-w-md rounded-lg p-0 shadow-xl backdrop:bg-black/40']) }}>
    <div class="flex max-h-[90vh] flex-col">
        {{-- Pinned header: the close button stays visible while the body scrolls. --}}
        <div class="flex shrink-0 items-start justify-between gap-3 border-b border-gray-100 px-6 py-4">
            <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
            <button type="button" onclick="document.getElementById('{{ $id }}').close()" aria-label="Close dialog"
                    class="-mr-2 -mt-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                <x-ui.icon name="x" class="h-4 w-4" />
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-6 py-4">
            <div class="mb-4 text-sm text-gray-600">{{ $slot }}</div>

            <p class="mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-800">
                <x-ui.icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ $warning }}</span>
            </p>

            @if ($formAction)
                <form method="POST" action="{{ $formAction }}">
                    @csrf
                    @if (strtoupper($formMethod) !== 'POST')
                        @method($formMethod)
                    @endif
            @endif

            @isset($fields)
                <div class="mb-4 space-y-3">{{ $fields }}</div>
            @endisset

            @if ($confirmPhrase)
                <div class="mb-4">
                    <label for="{{ $id }}-confirmation" class="mb-1 block text-sm font-medium text-gray-700">
                        Type <strong>{{ $confirmPhrase }}</strong> to confirm
                    </label>
                    <input type="text" id="{{ $id }}-confirmation" name="confirmation" required
                           pattern="{{ preg_quote($confirmPhrase, '/') }}" placeholder="{{ $confirmPhrase }}"
                           class="w-full rounded-lg border border-red-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>
            @endif

            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" onclick="document.getElementById('{{ $id }}').close()">
                    {{ $cancelLabel }}
                </x-ui.button>
                @if ($formId)
                    <x-ui.button type="submit" variant="danger" id="{{ $id }}-confirm" form="{{ $formId }}"
                                 data-confirm-label="{{ $confirmLabel }}" :disabled="$countdown > 0">{{ $confirmLabel }}</x-ui.button>
                @else
                    <x-ui.button type="submit" variant="danger"
                                 data-confirm-label="{{ $confirmLabel }}" :disabled="$countdown > 0">{{ $confirmLabel }}</x-ui.button>
                @endif
            </div>

            @if ($formAction)
                </form>
            @endif
        </div>
    </div>
</dialog>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('dialog[data-confirm-countdown]').forEach((dialog) => {
                    const seconds = Number.parseInt(dialog.dataset.confirmCountdown, 10);
                    const button = dialog.querySelector('[data-confirm-label]');

                    if (!button || !Number.isFinite(seconds) || seconds < 1) {
                        return;
                    }

                    const label = button.dataset.confirmLabel;
                    let remaining = seconds;
                    let timer = null;

                    const render = () => {
                        button.disabled = remaining > 0;
                        button.textContent = remaining > 0 ? `${label} (${remaining}s)` : label;
                    };

                    const stop = () => {
                        if (timer !== null) {
                            window.clearInterval(timer);
                            timer = null;
                        }
                    };

                    const reset = () => {
                        stop();
                        remaining = seconds;
                        render();
                    };

                    const start = () => {
                        reset();
                        timer = window.setInterval(() => {
                            remaining -= 1;
                            render();

                            if (remaining <= 0) {
                                stop();
                            }
                        }, 1000);
                    };

                    const observer = new MutationObserver(() => {
                        if (dialog.open) {
                            start();
                        } else {
                            reset();
                        }
                    });

                    observer.observe(dialog, { attributes: true, attributeFilter: ['open'] });
                    dialog.addEventListener('close', reset);
                    window.addEventListener('pagehide', () => {
                        observer.disconnect();
                        stop();
                    });

                    reset();
                });
            });
        </script>
    @endpush
@endonce
