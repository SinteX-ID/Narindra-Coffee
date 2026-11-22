<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111111">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>{{ $title ?? 'Pemasangan' }} — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body
    class="min-h-screen bg-[var(--color-bg)] antialiased"
    x-data="{ online: navigator.onLine }"
    @online.window="online = true"
    @offline.window="online = false"
>
    <main id="main-content" class="mx-auto w-full max-w-2xl px-4 py-8 md:py-12">
        {{ $slot }}
    </main>
</body>
</html>
