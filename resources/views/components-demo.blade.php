<x-layouts.app title="Contoh Komponen">
    <div class="space-y-5">
        <x-card>
            <h1 class="text-2xl font-bold">Contoh komponen</h1>
            <p class="mt-1 text-sm text-[var(--color-muted)]">
                Halaman internal untuk memeriksa design system hitam-putih.
            </p>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Tombol</h2>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-button>Primer</x-button>
                <x-button variant="secondary">Sekunder</x-button>
                <x-button variant="danger">Bahaya</x-button>
                <x-button disabled>Ter neutralkan</x-button>
            </div>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Badge status</h2>
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <x-badge status="menunggu_bayar" />
                <x-badge status="antre" />
                <x-badge status="proses" />
                <x-badge status="selesai" />
                <x-badge status="dibatalkan" />
            </div>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Form</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <x-input label="Nama produk" name="contoh_nama" placeholder="Contoh: Coffee Latte" />
                <x-select
                    label="Kategori"
                    name="contoh_kategori"
                    :options="['kopi' => 'Kopi', 'makanan' => 'Makanan']"
                />
                <x-textarea label="Catatan" name="contoh_catatan" placeholder="Catatan opsional" />
                <div>
                    <p class="mb-1.5 text-sm font-semibold">Jumlah</p>
                    <x-stepper name="contoh_jumlah" :value="2" />
                </div>
            </div>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Modal konfirmasi</h2>
            <p class="mt-1 text-sm text-[var(--color-muted)]">Aksi merusak selalu meminta konfirmasi.</p>
            <div class="mt-4">
                <x-modal-confirm
                    title="Batalkan pesanan?"
                    trigger="Buka konfirmasi"
                    label="Ya, batalkan"
                    action="{{ route('components.demo') }}"
                >
                    Pesanan yang dibatalkan tidak dapat dikembalikan.
                </x-modal-confirm>
            </div>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Toast</h2>
            <div class="mt-4">
                <x-toast :demo="true" />
                <p class="text-sm text-[var(--color-muted)]">Contoh notifikasi tampil di bagian bawah layar.</p>
            </div>
        </x-card>

        <x-empty-state
            icon="◻"
            title="Belum ada pesanan"
            description="Pesanan baru akan muncul di sini setelah dibuat kasir."
        />
    </div>
</x-layouts.app>
