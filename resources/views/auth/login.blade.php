<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111111">
    <title>Masuk — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-sm items-center justify-center px-4 py-10">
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
                    <x-button type="submit" class="w-full">Masuk</x-button>
                </form>
            </x-card>

            <p class="mt-4 text-center text-xs text-[var(--color-muted)]">
                {{ tanggal_id(now()) }} · Asia/Jakarta (WIB)
            </p>
        </div>
    </main>
</body>
</html>
