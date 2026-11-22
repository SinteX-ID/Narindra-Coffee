@props([
    'rows' => 3,
    'label' => 'Memuat data',
])

<div
    role="status"
    aria-live="polite"
    aria-label="{{ $label }}"
    class="animate-pulse space-y-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5"
>
    <span class="sr-only">{{ $label }}</span>
    @for ($i = 0; $i < (int) $rows; $i++)
        <div class="h-12 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]" aria-hidden="true"></div>
    @endfor
</div>
