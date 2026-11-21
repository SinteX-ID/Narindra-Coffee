@props([
    'name' => 'quantity',
    'value' => 1,
    'min' => 1,
])

<div x-data="{ qty: {{ (int) $value }} }" class="inline-flex items-center gap-2">
    <button
        type="button"
        @click="qty = Math.max({{ (int) $min }}, qty - 1)"
        aria-label="Kurangi jumlah"
        class="flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] text-lg"
    >
        −
    </button>

    <input
        type="number"
        name="{{ $name }}"
        min="{{ (int) $min }}"
        x-model.number="qty"
        readonly
        aria-label="Jumlah"
        class="h-11 w-16 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] text-center text-base"
    >

    <button
        type="button"
        @click="qty = qty + 1"
        aria-label="Tambah jumlah"
        class="flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] text-lg"
    >
        +
    </button>
</div>
