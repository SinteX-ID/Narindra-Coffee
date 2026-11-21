@props([
    'variant' => 'primary',
    'type' => 'button',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-[var(--color-inverse)] text-[var(--color-inverse-text)] border border-[var(--color-border)]',
        'danger' => 'bg-[var(--color-surface)] text-[var(--color-text)] border-2 border-[var(--color-border)]',
        default => 'bg-[var(--color-surface)] text-[var(--color-text)] border border-[var(--color-border)]',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge([
        'class' => 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-5 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 '.$variantClasses,
    ]) }}
>
    {{ $slot }}
</button>
