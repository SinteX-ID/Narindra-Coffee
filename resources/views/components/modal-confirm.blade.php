@props([
    'title' => 'Konfirmasi',
    'action' => '',
    'method' => 'POST',
    'trigger' => 'Buka',
    'label' => 'Ya, lanjutkan',
])

@php($modalId = 'confirm-'.\Illuminate\Support\Str::random(8))

<div x-data="{ open: false }" @keydown.escape.window="if (open) open = false">
    <button
        type="button"
        @click="open = true; $nextTick(() => $refs.batal?.focus())"
        :aria-expanded="open"
        aria-haspopup="dialog"
        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-5 text-sm font-semibold"
    >
        {{ $trigger }}
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition.opacity
        @click.self="open = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="{{ $modalId }}-title"
            aria-describedby="{{ $modalId }}-description"
            class="w-full max-w-sm rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5"
        >
            <h2 id="{{ $modalId }}-title" class="text-lg font-bold">{{ $title }}</h2>
            <div id="{{ $modalId }}-description" class="mt-2 text-sm text-[var(--color-muted)]">{{ $slot }}</div>

            <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    x-ref="batal"
                    @click="open = false"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-5 text-sm font-semibold"
                >
                    Batal
                </button>

                <form method="POST" action="{{ $action }}">
                    @csrf
                    @method($method)
                    <button
                        type="submit"
                        data-critical
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border-2 border-[var(--color-border)] bg-[var(--color-surface)] px-5 text-sm font-semibold sm:w-auto"
                    >
                        {{ $label }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
