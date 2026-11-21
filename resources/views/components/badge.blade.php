@props(['status' => ''])

@php
    $statusMap = [
        'menunggu_bayar' => ['⏳', 'Menunggu bayar'],
        'antre' => ['🧾', 'Antre'],
        'proses' => ['⚙', 'Proses'],
        'selesai' => ['✓', 'Selesai'],
        'dibatalkan' => ['✕', 'Dibatalkan'],
    ];

    [$icon, $label] = $statusMap[$status] ?? ['•', (string) $status];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex min-h-8 items-center gap-1.5 rounded-full border border-[var(--color-border)] px-3 text-xs font-semibold',
]) }}>
    <span aria-hidden="true">{{ $icon }}</span>
    <span>{{ $label }}</span>
</span>
