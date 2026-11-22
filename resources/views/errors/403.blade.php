<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111111">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>Akses ditolak — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center gap-4 px-5 py-10">
        <section class="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">403</p>
            <h1 class="mt-2 text-2xl font-bold">Akses ditolak</h1>
            <p class="mt-2 text-sm text-[var(--color-muted)]">
                Akun Anda tidak memiliki izin membuka halaman ini.
            </p>
            @auth
                <div class="mt-6">
                    <a href="{{ auth()->user()->role->home() }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[var(--color-inverse)] px-5 font-semibold text-[var(--color-inverse-text)]">
                        Kembali ke dashboard
                    </a>
                </div>
            @endauth
        </section>
    </main>
</body>
</html>
