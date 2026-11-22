<x-layouts.installer title="Pemasangan Aplikasi">
    @php
        $allRequirementsOk = collect($requirements)->every(fn (array $item): bool => $item['ok']);
    @endphp

    <x-card>
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Pemasangan</p>
        <h1 class="mt-1 text-2xl font-bold">Siapkan aplikasi kasir</h1>
        <p class="mt-2 text-sm text-[var(--color-muted)]">
            Halaman ini hanya tersedia sebelum aplikasi terpasang. Setelah selesai, alamat /install akan terkunci.
        </p>

        <ol aria-label="Langkah pemasangan" class="mt-5 grid grid-cols-3 gap-2 text-center text-xs font-semibold sm:text-sm">
            <li class="rounded-lg border border-[var(--color-border)] px-2 py-3" aria-current="step">1. Periksa syarat</li>
            <li class="rounded-lg border border-[var(--color-border)] px-2 py-3">2. Isi pengaturan</li>
            <li class="rounded-lg border border-[var(--color-border)] px-2 py-3">3. Selesai</li>
        </ol>
    </x-card>

    <x-card class="mt-5">
        <h2 class="text-lg font-bold">1. Syarat sistem</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($requirements as $requirement)
                <li class="flex gap-2 rounded-lg border border-[var(--color-border)] p-3">
                    <span aria-hidden="true" class="font-bold">{{ $requirement['ok'] ? '[✓]' : '[!]' }}</span>
                    <span>
                        <span class="block font-semibold">{{ $requirement['label'] }}</span>
                        <span class="block text-[var(--color-muted)]">{{ $requirement['detail'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>

        @if (! $allRequirementsOk)
            <x-state.error message="Ada syarat yang belum terpenuhi. Perbaiki sebelum melanjutkan." />
        @endif
    </x-card>

    <x-card class="mt-5">
        <h2 class="text-lg font-bold">2. Konfigurasi awal</h2>

        @if ($errors->any())
            <x-state.error message="Periksa kembali isian berikut:">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-state.error>
        @endif

        <form method="POST" action="{{ route('install.store') }}" enctype="multipart/form-data" class="mt-4 space-y-5">
            @csrf
            <input type="hidden" name="connection" value="{{ $connection }}">
            <input type="hidden" name="app_url" value="{{ old('app_url', url('/')) }}">

            <fieldset class="space-y-3">
                <legend class="text-sm font-bold">Koneksi database</legend>
                <p class="text-xs text-[var(--color-muted)]">
                    Gunakan MySQL/MariaDB di hosting. Host, port, username, dan password diisi sesuai akun database hosting.
                </p>

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input name="host" label="Host database" value="{{ old('host', request()->old('host', 'localhost')) }}" autocomplete="off" />
                    <x-input name="port" label="Port database" value="{{ old('port', '3306') }}" inputmode="numeric" autocomplete="off" />
                </div>

                <x-input name="database" label="Nama database" value="{{ old('database') }}" autocomplete="off" />

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input name="username" label="Username database" value="{{ old('username') }}" autocomplete="off" />
                    <x-input name="password" label="Password database" type="password" autocomplete="new-password" />
                </div>
            </fieldset>

            <fieldset class="space-y-3 border-t border-[var(--color-border)] pt-5">
                <legend class="text-sm font-bold">Data toko</legend>
                <x-input name="store_name" label="Nama toko" value="{{ old('store_name') }}" required autocomplete="organization" />
                <x-input name="store_address" label="Alamat toko" value="{{ old('store_address') }}" autocomplete="street-address" />
                <x-input name="store_phone" label="Telepon toko" value="{{ old('store_phone') }}" autocomplete="tel" />
                <x-input name="logo" label="Logo toko (opsional)" type="file" accept="image/jpeg,image/png,image/webp" />
            </fieldset>

            <fieldset class="space-y-3 border-t border-[var(--color-border)] pt-5">
                <legend class="text-sm font-bold">Akun admin pertama</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input name="admin_name" label="Nama admin" value="{{ old('admin_name') }}" required autocomplete="name" />
                    <x-input name="admin_username" label="Username admin" value="{{ old('admin_username', 'admin') }}" required autocomplete="username" />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input name="admin_password" label="Password admin" type="password" required autocomplete="new-password" />
                    <x-input name="admin_password_confirmation" label="Ulangi password admin" type="password" required autocomplete="new-password" />
                </div>
            </fieldset>

            <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border border-[var(--color-border)] p-4 text-sm">
                <input type="checkbox" name="sample_menu" value="1" class="mt-0.5 h-5 w-5 shrink-0" @checked(old('sample_menu', $sampleMenu))>
                <span>
                    <span class="font-semibold">Muat menu contoh</span>
                    <span class="mt-1 block text-[var(--color-muted)]">Kategori dan produk contoh bisa diubah later lewat menu Admin.</span>
                </span>
            </label>

            <p x-show="!online" x-cloak role="alert" class="text-sm font-bold">[!] Tidak terhubung. Pemasangan memerlukan koneksi.</p>

            <x-button
                type="submit"
                x-bind:disabled="!online || !{{ $allRequirementsOk ? 'true' : 'false' }}"
                data-critical
                class="w-full"
            >
                Pasang aplikasi
            </x-button>
        </form>
    </x-card>
</x-layouts.installer>
