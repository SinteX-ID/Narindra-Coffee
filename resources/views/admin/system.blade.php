<x-layouts.app :title="__('admin.system')">
    <x-card>
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Admin</p>
        <h1 class="mt-1 text-2xl font-bold">{{ __('admin.system') }}</h1>
        <p class="mt-2 text-sm text-[var(--color-muted)]">
            Ringkasan versi, koneksi, ruang disk, dan kondisi backup terakhir.
        </p>

        <dl class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg border border-[var(--color-border)] p-4">
                <dt class="text-xs text-[var(--color-muted)]">Versi aplikasi</dt>
                <dd class="mt-1 text-lg font-bold">v{{ $status['version'] }}</dd>
            </div>
            <div class="rounded-lg border border-[var(--color-border)] p-4">
                <dt class="text-xs text-[var(--color-muted)]">Versi PHP</dt>
                <dd class="mt-1 text-lg font-bold">{{ $status['php_version'] }}</dd>
            </div>
            <div class="rounded-lg border border-[var(--color-border)] p-4">
                <dt class="text-xs text-[var(--color-muted)]">Lingkungan</dt>
                <dd class="mt-1 text-lg font-bold">{{ ucfirst($status['environment']) }}</dd>
            </div>
            <div class="rounded-lg border border-[var(--color-border)] p-4">
                <dt class="text-xs text-[var(--color-muted)]">Mode debug</dt>
                <dd class="mt-1 text-lg font-bold">{{ $status['debug'] ? 'Aktif' : 'Nonaktif' }}</dd>
            </div>
        </dl>
    </x-card>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-card>
            <h2 class="text-lg font-bold">Database</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-[var(--color-muted)]">Driver</dt>
                    <dd class="font-semibold">{{ strtoupper($status['database']['driver']) }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-[var(--color-muted)]">Nama</dt>
                    <dd class="truncate font-semibold">{{ $status['database']['name'] }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-[var(--color-muted)]">Koneksi</dt>
                    <dd class="font-semibold">{{ $status['database']['connected'] ? '[✓] Terhubung' : '[!] Terputus' }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Ruang disk</h2>
            @if ($status['disk']['free'] === null)
                <p class="mt-3 text-sm">[!] Informasi ruang disk tidak tersedia.</p>
            @else
                <p class="mt-3 text-2xl font-bold">{{ \App\Services\BackupService::humanSize($status['disk']['free']) }}</p>
                <p class="mt-1 text-sm text-[var(--color-muted)]">
                    Tersedia dari total {{ \App\Services\BackupService::humanSize($status['disk']['total']) }}
                    @if ($status['disk']['percent'] !== null)
                        ({{ $status['disk']['percent'] }}%)
                    @endif
                </p>
            @endif
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Backup terakhir</h2>
            @if ($status['last_backup'] === null)
                <p class="mt-3 text-sm">[!] Belum ada backup.</p>
            @else
                <p class="mt-3 text-sm font-bold">{{ $status['last_backup']['name'] }}</p>
                <p class="mt-1 text-xs text-[var(--color-muted)]">
                    {{ tanggal_id($status['last_backup']['created_at']) }} · {{ $status['last_backup']['created_at']->format('H:i') }} WIB
                </p>
            @endif
            <p class="mt-3 text-sm">
                {{ $status['backup_stale'] ? '[!] Backup perlu diperbarui.' : '[✓] Backup masih dalam batas aman.' }}
            </p>
            <a href="{{ route('admin.backups.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold">
                Buka halaman backup
            </a>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Syarat sistem</h2>
            <ul class="mt-3 space-y-1 text-sm">
                @foreach ($status['requirements'] as $requirement)
                    <li class="flex gap-2">
                        <span aria-hidden="true" class="font-bold">{{ $requirement['ok'] ? '[✓]' : '[!]' }}</span>
                        <span>{{ $requirement['label'] }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    </div>
</x-layouts.app>
