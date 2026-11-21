<x-layouts.app>
    <x-card>
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">
            Dashboard {{ $roleLabel }}
        </p>
        <h1 class="mt-1 text-2xl font-bold">Halo, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-sm text-[var(--color-muted)]">
            Halaman ini adalah placeholder untuk role {{ $roleLabel }}. Fitur operasional akan dibuat pada phase berikutnya.
        </p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg border border-[var(--color-border)] p-4">
                <p class="text-xs text-[var(--color-muted)]">Role aktif</p>
                <p class="mt-0.5 font-semibold">{{ $roleLabel }}</p>
            </div>
            <div class="rounded-lg border border-[var(--color-border)] p-4">
                <p class="text-xs text-[var(--color-muted)]">Hari ini</p>
                <p class="mt-0.5 font-semibold">{{ tanggal_id(now()) }}</p>
            </div>
        </div>

        <div class="mt-6">
            <a
                href="{{ route('components.demo') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-5 text-sm font-semibold"
            >
                Lihat contoh komponen
            </a>
        </div>
    </x-card>
</x-layouts.app>
