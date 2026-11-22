@props([
    'message' => 'Data gagal dimuat.',
])

<div
    role="alert"
    class="rounded-xl border-2 border-[var(--color-border)] bg-[var(--color-surface)] p-5"
>
    <p class="font-bold">[!] {{ $message }}</p>
    <div class="mt-2 text-sm text-[var(--color-muted)]">{{ $slot }}</div>
</div>
