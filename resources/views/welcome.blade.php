<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111111">
    <title>{{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center gap-6 px-5 py-10">
        <section class="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Status sistem</p>
            <h1 class="mt-2 text-2xl font-bold">{{ config('app.name') }}</h1>
            <p class="mt-1 text-sm text-[var(--color-muted)]">POS kedai kopi — dipakai lewat browser.</p>

            <dl class="mt-6 divide-y divide-[var(--color-border)] border-t border-[var(--color-border)] text-sm">
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-[var(--color-muted)]">Database</dt>
                    <dd class="font-semibold">{{ $dbStatus }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-[var(--color-muted)]">Zona waktu</dt>
                    <dd class="font-semibold">{{ config('app.timezone') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-[var(--color-muted)]">Bahasa</dt>
                    <dd class="font-semibold">{{ strtoupper(app()->getLocale()) }}</dd>
                </div>
            </dl>
        </section>

        <p class="text-center text-xs text-[var(--color-muted)]">
            {{ now()->translatedFormat('l, d M Y H:i') }} WIB
        </p>
    </main>
</body>
</html>
