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
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>{{ $title ?? config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @stack('head')
</head>
<body
    class="min-h-screen antialiased"
    x-data="{ online: navigator.onLine }"
    @online.window="online = true"
    @offline.window="online = false"
    x-init="$watch('online', (value) => document.documentElement.classList.toggle('offline', !value)); document.documentElement.classList.toggle('offline', !online)"
>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:min-h-11 focus:rounded-lg focus:border focus:border-[var(--color-border)] focus:bg-[var(--color-surface)] focus:px-4 focus:py-2 focus:font-semibold"
    >
        Lewati ke konten
    </a>

    @php
        $user = auth()->user();
        $storeName = setting('store_name', config('app.name'));
        $logoPath = setting('logo_path');
        $homeUrl = $user->role->home();
    @endphp

    <div class="min-h-screen pb-20 md:pb-0">
        <div
            x-cloak
            x-show="!online"
            role="alert"
            aria-live="assertive"
            class="border-b-2 border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-center text-sm font-bold"
        >
            [!] Tidak terhubung. Tombol bayar, batalkan, dan tutup shift dinonaktifkan. Draft pesanan tetap tersimpan di perangkat.
        </div>

        <header class="sticky top-0 z-30 border-b border-[var(--color-border)] bg-[var(--color-surface)]">
            <div class="mx-auto flex w-full max-w-5xl items-center gap-3 px-4 py-3">
                <a href="{{ $homeUrl }}" class="flex min-w-0 items-center gap-3">
                    @if ($logoPath)
                        <img
                            src="{{ upload_url($logoPath) }}"
                            alt="Logo {{ $storeName }}"
                            class="h-10 w-10 shrink-0 rounded border border-[var(--color-border)] object-cover"
                        >
                    @else
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded border border-[var(--color-border)] bg-[var(--color-inverse)] font-bold text-[var(--color-inverse-text)]">
                            {{ mb_substr((string) $storeName, 0, 1) }}
                        </span>
                    @endif

                    <span class="min-w-0">
                        <span class="block truncate font-bold">{{ $storeName }}</span>
                        <span class="block truncate text-xs text-[var(--color-muted)]">
                            {{ tanggal_id(now()) }} · Asia/Jakarta (WIB)
                        </span>
                    </span>
                </a>

                <div class="ml-auto hidden items-center gap-3 md:flex">
                    <nav class="flex items-center gap-1" aria-label="Navigasi utama">
                        <a href="{{ $homeUrl }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                            Dashboard
                        </a>
                        @if (in_array($user->role, [\App\Enums\Role::Kasir, \App\Enums\Role::Owner, \App\Enums\Role::Admin], true))
                            <a href="{{ route('kasir.riwayat.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Riwayat
                            </a>
                        @endif
                        @if (in_array($user->role, [\App\Enums\Role::Owner, \App\Enums\Role::Admin], true))
                            <a href="{{ route('audit.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Audit
                            </a>
                        @endif
                        @if ($user->role === \App\Enums\Role::Admin)
                            <a href="{{ route('admin.categories.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Kategori
                            </a>
                            <a href="{{ route('admin.products.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Produk
                            </a>
                            <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Pengguna
                            </a>
                            <a href="{{ route('admin.settings.edit') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Pengaturan
                            </a>
                            <a href="{{ route('admin.backups.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Backup
                            </a>
                            <a href="{{ route('admin.system.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Sistem
                            </a>
                        @else
                            <a href="{{ route('components.demo') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold hover:bg-[var(--color-bg)]">
                                Komponen
                            </a>
                        @endif
                    </nav>

                    <span class="border-l border-[var(--color-border)] pl-3 text-sm">
                        {{ $user->name }}
                        <span class="text-[var(--color-muted)]">({{ $user->role->label() }})</span>
                    </span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-border)] px-3 text-sm font-semibold">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-5xl px-4 py-6">
            <x-toast />
            {{ $slot }}
        </main>

        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--color-border)] bg-[var(--color-surface)] md:hidden" aria-label="Navigasi bawah">
            <div class="mx-auto flex w-full max-w-md items-center justify-around px-2 py-1">
                <a href="{{ $homeUrl }}" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                    <span aria-hidden="true" class="text-lg">▦</span>
                    <span>Dashboard</span>
                </a>
                @if ($user->role === \App\Enums\Role::Admin)
                    <a href="{{ route('admin.products.index') }}" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                        <span aria-hidden="true" class="text-lg">◫</span>
                        <span>Produk</span>
                    </a>
                    <a href="{{ route('admin.settings.edit') }}" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                        <span aria-hidden="true" class="text-lg">⚙</span>
                        <span>Atur</span>
                    </a>
                @elseif ($user->role === \App\Enums\Role::Kasir)
                    <a href="{{ route('kasir.index') }}" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                        <span aria-hidden="true" class="text-lg">▦</span>
                        <span>Pesan</span>
                    </a>
                    <a href="{{ route('kasir.riwayat.index') }}" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                        <span aria-hidden="true" class="text-lg">≡</span>
                        <span>Riwayat</span>
                    </a>
                @else
                    @if (in_array($user->role, [\App\Enums\Role::Owner, \App\Enums\Role::Admin], true))
                        <a href="{{ route('kasir.riwayat.index') }}" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                            <span aria-hidden="true" class="text-lg">≡</span>
                            <span>Riwayat</span>
                        </a>
                        <a href="{{ route('audit.index') }}" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                            <span aria-hidden="true" class="text-lg">※</span>
                            <span>Audit</span>
                        </a>
                    @else
                        <a href="{{ route('components.demo') }}" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                            <span aria-hidden="true" class="text-lg">◫</span>
                            <span>Komponen</span>
                        </a>
                    @endif
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-14 min-w-20 flex-col items-center justify-center gap-0.5 text-xs font-semibold">
                        <span aria-hidden="true" class="text-lg">↪</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </nav>
    </div>
</body>
</html>
