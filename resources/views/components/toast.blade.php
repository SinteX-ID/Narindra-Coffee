@props(['demo' => false])

@php
    $message = $demo ? 'Contoh notifikasi: perubahan tersimpan.' : (session('status') ?? session('error'));
@endphp

@if ($message)
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => { show = false }, 6000)"
        x-show="show"
        x-cloak
        role="status"
        aria-live="polite"
        class="fixed inset-x-4 bottom-24 z-40 mx-auto flex max-w-sm items-start justify-between gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-4 text-sm shadow-lg md:bottom-6"
    >
        <span>{{ $message }}</span>
        <button
            type="button"
            @click="show = false"
            aria-label="Tutup notifikasi"
            class="-my-2 flex min-h-11 min-w-11 items-center justify-center"
        >
            ✕
        </button>
    </div>
@endif
