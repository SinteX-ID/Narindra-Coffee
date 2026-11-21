@props([
    'title' => 'Konfirmasi',
    'action' => '',
    'method' => 'POST',
    'trigger' => 'Buka',
    'label' => 'Ya, lanjutkan',
])

<div x-data="{ open: false }">
    <button
        type="button"
        @click="open = true"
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
            aria-label="{{ $title }}"
            class="w-full max-w-sm rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5"
        >
            <h2 class="text-lg font-bold">{{ $title }}</h2>
            <div class="mt-2 text-sm text-[var(--color-muted)]">{{ $slot }}</div>

            <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-end">
                <button
                    type="button"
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
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border-2 border-[var(--color-border)] bg-[var(--color-surface)] px-5 text-sm font-semibold sm:w-auto"
                    >
                        {{ $label }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
