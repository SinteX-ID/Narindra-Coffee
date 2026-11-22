@props([
    'icon' => '○',
    'title' => 'Belum ada data',
    'description' => null,
])

<div
    role="status"
    {{ $attributes->merge([
        'class' => 'flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-surface)] p-8 text-center',
    ]) }}
>
    <div aria-hidden="true" class="text-3xl">{{ $icon }}</div>
    <p class="font-semibold">{{ $title }}</p>

    @if ($description)
        <p class="max-w-sm text-sm text-[var(--color-muted)]">{{ $description }}</p>
    @endif

    {{ $slot }}
</div>
