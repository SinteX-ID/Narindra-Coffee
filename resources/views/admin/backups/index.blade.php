<x-layouts.app :title="__('admin.backups')">
    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Admin</p>
                <h1 class="mt-1 text-2xl font-bold">{{ __('admin.backups') }}</h1>
                <p class="mt-2 text-sm text-[var(--color-muted)]">
                    Backup otomatis berjalan setiap hari pukul 02.00 WIB. Retensi: 14 backup harian dan 8 mingguan.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.backups.store') }}">
                @csrf
                <x-button type="submit" x-bind:disabled="!online" data-critical>
                    Jalankan backup sekarang
                </x-button>
            </form>
        </div>

        @if ($stale)
            <x-state.error :message="'Belum ada backup valid dalam '.$staleHours.' jam terakhir. Jalankan backup manual sekarang.'" />
        @endif
    </x-card>

    <x-card class="mt-5">
        <h2 class="text-lg font-bold">Daftar backup</h2>

        @if (count($backups) === 0)
            <x-empty-state
                class="mt-4"
                icon="▤"
                title="Belum ada backup"
                description="Jalankan backup manual atau tunggu jadwal halaman berikutnya."
            />
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($backups as $backup)
                    <li class="rounded-lg border border-[var(--color-border)] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">{{ $backup['name'] }}</p>
                                <p class="mt-1 text-xs text-[var(--color-muted)]">
                                    {{ tanggal_id($backup['created_at']) }} · {{ $backup['created_at']->format('H:i') }} WIB ·
                                    {{ \App\Services\BackupService::humanSize($backup['size']) }}
                                </p>
                            </div>

                            <a
                                href="{{ route('admin.backups.download', $backup['name']) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold"
                                @click.prevent="if (!online) return"
                                :aria-disabled="!online"
                                data-critical
                            >
                                Unduh
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</x-layouts.app>
