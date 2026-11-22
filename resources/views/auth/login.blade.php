<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111111">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Masuk — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body
    class="min-h-screen antialiased"
    x-data="{ online: navigator.onLine }"
    @online.window="online = true"
    @offline.window="online = false"
    x-init="$watch('online', (value) => document.documentElement.classList.toggle('offline', !value)); document.documentElement.classList.toggle('offline', !online)"
>
    <main class="mx-auto flex min-h-screen w-full max-w-sm flex-col justify-center px-4 py-10">
        <div
            x-cloak
            x-show="!online"
            role="alert"
            aria-live="assertive"
            class="mb-4 rounded-lg border-2 border-[var(--color-border)] bg-[var(--color-surface)] p-3 text-center text-sm font-bold"
        >
            [!] Tidak terhubung. Periksa jaringan sebelum masuk.
        </div>

        <div class="w-full">
            @if (session('status'))
                <div role="status" class="mb-4 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-4 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Masuk</p>
                <h1 class="mt-1 text-2xl font-bold">{{ setting('store_name', config('app.name')) }}</h1>
                <p class="mt-1 text-sm text-[var(--color-muted)]">Gunakan username dan password akun Anda.</p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                    @csrf
                    <x-input
                        label="Username"
                        name="username"
                        autocomplete="username"
                        autofocus
                    />
                    <x-input
                        label="Password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                    />
                    <x-button type="submit" x-bind:disabled="!online" data-critical class="w-full">Masuk</x-button>
                </form>
            </x-card>

            <p class="mt-4 text-center text-xs text-[var(--color-muted)]">
                {{ tanggal_id(now()) }} · Asia/Jakarta (WIB)
            </p>
        </div>
    </main>
</body>
</html>
