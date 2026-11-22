<x-layouts.installer title="Pemasangan Selesai">
    <x-card>
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Pemasangan</p>
        <h1 class="mt-1 text-2xl font-bold">Aplikasi siap dipakai</h1>
        <p class="mt-2 text-sm">
            {{ $storeName }} sudah terpasang. Akun admin dengan username <strong>{{ $username }}</strong> sudah dibuat.
        </p>

        <div class="mt-5 rounded-lg border border-[var(--color-border)] p-4 text-sm">
            <p class="font-bold">[!] Halaman /install sekarang terkunci</p>
            <p class="mt-1 text-[var(--color-muted)]">
                File penanda sudah dibuat dan database sudah berisi akun. Halaman ini akan mengembalikan 404 jika dibuka kembali.
            </p>
        </div>

        <div class="mt-5 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('login') }}" class="inline-flex min-h-12 flex-1 items-center justify-center rounded-lg bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)]">
                Masuk ke aplikasi
            </a>
            <a href="{{ route('pwa.manifest') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-[var(--color-border)] px-5 text-sm font-semibold">
                Lihat manifest
            </a>
        </div>
    </x-card>
</x-layouts.installer>
