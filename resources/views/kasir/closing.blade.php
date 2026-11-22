<x-layouts.app title="Tutup Shift Kasir">
    @php
        $appData = [
            'denominations' => collect($preview['denominations'])
                ->map(fn (int $denomination): array => [
                    'denomination' => $denomination,
                    'quantity' => (int) ($oldDenominations[$denomination] ?? 0),
                ])
                ->values()
                ->all(),
            'expectedCash' => $preview['expected_cash'],
            'pendingCount' => $preview['pending_count'],
            'inProgressCount' => $preview['in_progress_count'],
            'note' => $oldNote,
            'confirmInProgress' => $oldConfirm,
        ];
    @endphp

    <div x-data="closingApp({!! \Illuminate\Support\Js::from($appData) !!})" class="space-y-5">
        <x-card>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Kasir</p>
                    <h1 class="mt-1 text-2xl font-bold">Tutup Shift</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        {{ tanggal_id($shift->business_date) }} · dibuka {{ $shift->opened_at->setTimezone('Asia/Jakarta')->format('H:i') }}
                    </p>
                </div>
                <a href="{{ route('kasir.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold">
                    Kembali
                </a>
            </div>
        </x-card>

        @if ($errors->any())
            <x-state.error message="Periksa kembali hitungan kas:">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-state.error>
        @endif

        <x-card>
            <ol aria-label="Langkah tutup shift" class="grid grid-cols-3 gap-2 text-center text-xs font-semibold sm:text-sm">
                <li :aria-current="step === 1 ? 'step' : null" class="rounded-lg border border-[var(--color-border)] px-2 py-3" :class="step >= 1 ? 'bg-[var(--color-inverse)] text-white' : 'bg-[var(--color-surface)]'">
                    <span class="block">1. Cek Kas</span>
                </li>
                <li :aria-current="step === 2 ? 'step' : null" class="rounded-lg border border-[var(--color-border)] px-2 py-3" :class="step >= 2 ? 'bg-[var(--color-inverse)] text-white' : 'bg-[var(--color-surface)]'">
                    <span class="block">2. Hitung Uang</span>
                </li>
                <li :aria-current="step === 3 ? 'step' : null" class="rounded-lg border border-[var(--color-border)] px-2 py-3" :class="step >= 3 ? 'bg-[var(--color-inverse)] text-white' : 'bg-[var(--color-surface)]'">
                    <span class="block">3. Selesai</span>
                </li>
            </ol>
        </x-card>

        <form id="closing-form" method="POST" action="{{ $action }}" @submit.prevent="submit">
            @csrf
            <input type="hidden" name="client_token" value="{{ $clientToken }}">
            <input type="hidden" name="confirm_in_progress" :value="confirmInProgress ? '1' : '0'">

            <template x-for="(row, index) in denominations" :key="row.denomination">
                <span class="hidden">
                    <input type="hidden" :name="'denominations[' + index + '][denomination]'" :value="row.denomination">
                    <input type="hidden" :name="'denominations[' + index + '][quantity]'" :value="row.quantity">
                </span>
            </template>

            <x-card x-show="step === 1" x-cloak>
                <h2 class="text-lg font-bold">Langkah 1 — Cek Kas</h2>
                <p class="mt-1 text-sm text-[var(--color-muted)]">Periksa ringkasan penjualan sebelum menghitung uang fisik.</p>

                <dl class="mt-4 divide-y divide-[var(--color-border)] rounded-lg border border-[var(--color-border)]">
                    <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <dt>Modal awal</dt>
                        <dd class="font-semibold">{{ rupiah($preview['opening_cash']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <dt>Penjualan tunai</dt>
                        <dd class="font-semibold">{{ rupiah($preview['cash_sales']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <dt>QRIS <span class="text-[var(--color-muted)]">(di luar kas)</span></dt>
                        <dd class="font-semibold">{{ rupiah($preview['qris_total']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <dt>Transfer <span class="text-[var(--color-muted)]">(di luar kas)</span></dt>
                        <dd class="font-semibold">{{ rupiah($preview['transfer_total']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 bg-[var(--color-bg)] px-4 py-3">
                        <dt class="text-sm font-semibold">Kas seharusnya</dt>
                        <dd class="text-lg font-bold" x-text="money({{ $preview['expected_cash'] }})">{{ rupiah($preview['expected_cash']) }}</dd>
                    </div>
                </dl>

                @if ($preview['pending_count'] > 0)
                    <div class="mt-4 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-4 text-sm">
                        <p class="font-bold">[!] Tidak bisa menutup shift</p>
                        <p class="mt-1 text-[var(--color-muted)]">
                            Masih ada {{ $preview['pending_count'] }} order menunggu bayar. Selesaikan atau batalkan dulu.
                        </p>
                    </div>
                @endif

                @if ($preview['in_progress_count'] > 0)
                    <label class="mt-4 flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border border-[var(--color-border)] p-4 text-sm">
                        <input type="checkbox" x-model="confirmInProgress" class="mt-0.5 h-5 w-5 shrink-0">
                        <span>
                            <span class="font-semibold">[!] Masih ada {{ $preview['in_progress_count'] }} order antre/proses</span>
                            <span class="mt-1 block text-[var(--color-muted)]">Centang untuk tetap menutup shift.</span>
                        </span>
                    </label>
                @endif

                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        @click="next"
                        :disabled="!online || !canLeaveFirst"
                        data-critical
                        class="inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-[var(--color-inverse)] px-6 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40 sm:w-auto"
                    >
                        <span x-text="!online ? 'Tidak terhubung' : 'Lanjut Hitung Uang'"></span>
                    </button>
                </div>
            </x-card>

            <x-card x-show="step === 2" x-cloak>
                <h2 class="text-lg font-bold">Langkah 2 — Hitung Uang</h2>
                <p class="mt-1 text-sm text-[var(--color-muted)]">Masukkan jumlah lembar/keping untuk setiap pecahan.</p>

                <div class="mt-4 divide-y divide-[var(--color-border)] rounded-lg border border-[var(--color-border)]">
                    <template x-for="(row, index) in denominations" :key="row.denomination">
                        <div class="flex items-center justify-between gap-2 px-3 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold" x-text="money(row.denomination)"></p>
                                <p class="text-xs text-[var(--color-muted)]" x-text="'Subtotal: ' + money(row.denomination * (Number(row.quantity) || 0))"></p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <button type="button" @click="increment(row)" aria-label="Tambah pecahan" class="flex h-11 w-11 items-center justify-center rounded-lg border border-[var(--color-border)] text-lg">+</button>
                                <input
                                    type="number"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    min="0"
                                    max="1000000"
                                    :value="row.quantity"
                                    @input="setQuantity(row, $event.target.value)"
                                    :aria-label="'Jumlah pecahan ' + row.denomination"
                                    class="h-11 w-16 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-2 text-center text-sm font-semibold"
                                >
                                <button type="button" @click="decrement(row)" aria-label="Kurangi pecahan" class="flex h-11 w-11 items-center justify-center rounded-lg border border-[var(--color-border)] text-lg">-</button>
                            </div>
                        </div>
                    </template>
                </div>

                <dl class="mt-4 space-y-2 rounded-lg border border-[var(--color-border)] p-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt>Uang fisik</dt>
                        <dd class="font-bold" x-text="money(countedCash)">Rp 0</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt>Kas seharusnya</dt>
                        <dd class="font-semibold" x-text="money({{ $preview['expected_cash'] }})">{{ rupiah($preview['expected_cash']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-[var(--color-border)] pt-2">
                        <dt>Selisih <span x-text="varianceIcon + ' ' + varianceLabel"></span></dt>
                        <dd class="font-bold" x-text="money(Math.abs(variance))"></dd>
                    </div>
                </dl>

                <label for="variance_note" class="mt-4 block text-sm font-semibold">
                    Catatan selisih
                    <template x-if="variance !== 0">
                        <span class="font-bold"> (wajib)</span>
                    </template>
                    <textarea
                        id="variance_note"
                        name="variance_note"
                        rows="3"
                        maxlength="500"
                        x-model="note"
                        placeholder="Contoh: kembalian kurang satu lembar"
                        class="mt-2 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-3 text-sm font-normal"
                    ></textarea>
                </label>

                <div class="mt-6 grid gap-2 sm:grid-cols-2">
                    <button type="button" @click="back" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-[var(--color-border)] px-6 text-sm font-semibold">
                        Kembali
                    </button>
                    <button
                        type="button"
                        @click="next"
                        :disabled="!online || !canLeaveSecond"
                        data-critical
                        class="inline-flex min-h-12 items-center justify-center rounded-lg bg-[var(--color-inverse)] px-6 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <span x-text="!online ? 'Tidak terhubung' : 'Lanjut Konfirmasi'"></span>
                    </button>
                </div>
            </x-card>

            <x-card x-show="step === 3" x-cloak>
                <h2 class="text-lg font-bold">Langkah 3 — Selesai</h2>
                <p class="mt-1 text-sm text-[var(--color-muted)]">Periksa ringkasan sebelum shift ditutup.</p>

                <dl class="mt-4 space-y-2 rounded-lg border border-[var(--color-border)] p-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt>Kas seharusnya</dt>
                        <dd class="font-semibold" x-text="money({{ $preview['expected_cash'] }})">{{ rupiah($preview['expected_cash']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt>Uang fisik</dt>
                        <dd class="font-semibold" x-text="money(countedCash)"></dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-[var(--color-border)] pt-2">
                        <dt class="font-bold">Selisih</dt>
                        <dd class="font-bold" x-text="varianceIcon + ' ' + varianceLabel + ' ' + money(Math.abs(variance))"></dd>
                    </div>
                    @if ($preview['in_progress_count'] > 0)
                        <div class="flex justify-between gap-3">
                            <dt>Order antre/proses</dt>
                            <dd>Ditutup dengan konfirmasi</dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-6 grid gap-2 sm:grid-cols-2">
                    <button type="button" @click="back" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-[var(--color-border)] px-6 text-sm font-semibold">
                        Kembali
                    </button>
                    <button
                        type="button"
                        @click="submit"
                        :disabled="!online"
                        data-critical
                        class="inline-flex min-h-12 items-center justify-center rounded-lg bg-[var(--color-inverse)] px-6 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <span x-text="!online ? 'Tidak terhubung' : 'Tutup Shift'"></span>
                    </button>
                </div>
            </x-card>

            <div
                x-cloak
                x-show="openConfirm"
                @click.self="openConfirm = false"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            >
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="closing-confirm-title"
                    aria-describedby="closing-confirm-description"
                    class="w-full max-w-sm rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5"
                >
                    <h2 id="closing-confirm-title" class="text-lg font-bold">Tutup shift sekarang?</h2>
                    <p id="closing-confirm-description" class="mt-2 text-sm text-[var(--color-muted)]">
                        Setelah ditutup, kasir tidak bisa membuat transaksi baru sampai shift berikutnya dibuka.
                    </p>
                    <div class="mt-6 grid gap-2 sm:grid-cols-2">
                        <button type="button" @click="openConfirm = false" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold">
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="confirmClose"
                            :disabled="!online || busy"
                            data-critical
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[var(--color-inverse)] px-4 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            <span x-text="!online ? 'Tidak terhubung' : (busy ? 'Memproses...' : 'Ya, Tutup Shift')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
