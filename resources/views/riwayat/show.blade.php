<x-layouts.app title="Detail Order">
    <div class="space-y-5">
        <x-card>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Riwayat Order</p>
                    <h1 class="mt-1 text-2xl font-bold">Order #{{ $order->order_no ?? '-' }}</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        {{ tanggal_id($order->business_date) }} · {{ $order->status->label() }}
                    </p>
                </div>
                <a
                    href="{{ route('kasir.riwayat.index', $query) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold"
                >
                    Kembali
                </a>
            </div>
        </x-card>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-card>
                <h2 class="text-lg font-bold">Informasi</h2>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3 border-b border-[var(--color-border)] pb-2">
                        <dt class="text-[var(--color-muted)]">Tipe</dt>
                        <dd class="font-semibold">{{ $order->order_type->label() }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-[var(--color-border)] pb-2">
                        <dt class="text-[var(--color-muted)]">Lokasi</dt>
                        <dd class="font-semibold">{{ $order->table_label ? 'Meja '.$order->table_label : ($order->customer_name ?: '-') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-[var(--color-border)] pb-2">
                        <dt class="text-[var(--color-muted)]">Kasir</dt>
                        <dd class="font-semibold">{{ $order->createdBy?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-[var(--color-border)] pb-2">
                        <dt class="text-[var(--color-muted)]">Shift</dt>
                        <dd class="font-semibold">{{ $order->shift?->status->value ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-[var(--color-border)] pb-2">
                        <dt class="text-[var(--color-muted)]">Metode bayar</dt>
                        <dd class="font-semibold">{{ $order->payment?->method->label() ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 font-bold">
                        <dt>Total</dt>
                        <dd>{{ rupiah($order->total) }}</dd>
                    </div>
                </dl>

                @if ($order->note)
                    <p class="mt-4 rounded-lg border border-[var(--color-border)] p-3 text-sm">
                        <span class="font-semibold">Catatan order:</span> {{ $order->note }}
                    </p>
                @endif

                @if ($order->cancel_reason)
                    <p class="mt-3 rounded-lg border-2 border-[var(--color-border)] p-3 text-sm">
                        <span class="font-semibold">Alasan batal:</span> {{ $order->cancel_reason }}
                        @if ($order->cancelledBy)
                            <span class="block text-[var(--color-muted)]">Oleh {{ $order->cancelledBy->name }}</span>
                        @endif
                    </p>
                @endif
            </x-card>

            <x-card>
                <h2 class="text-lg font-bold">Item Pesanan</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[360px] text-left text-sm">
                        <thead>
                            <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                                <th class="py-2 pr-3">Produk</th>
                                <th class="py-2 pr-3 text-right">Qty</th>
                                <th class="py-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr class="border-b border-[var(--color-border)]">
                                    <td class="py-3 pr-3">
                                        <span class="font-semibold">{{ $item->name_snapshot }}</span>
                                        @if ($item->note)
                                            <span class="mt-0.5 block text-xs text-[var(--color-muted)]">{{ $item->note }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3 text-right">{{ $item->quantity }}</td>
                                    <td class="py-3 text-right">{{ rupiah($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        @if ($order->payment)
            <x-card>
                <h2 class="text-lg font-bold">Pembayaran</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-lg border border-[var(--color-border)] p-4">
                        <dt class="text-xs text-[var(--color-muted)]">Total tagihan</dt>
                        <dd class="mt-1 font-bold">{{ rupiah($order->payment->amount_due) }}</dd>
                    </div>
                    <div class="rounded-lg border border-[var(--color-border)] p-4">
                        <dt class="text-xs text-[var(--color-muted)]">Uang diterima</dt>
                        <dd class="mt-1 font-bold">{{ rupiah($order->payment->amount_tendered) }}</dd>
                    </div>
                    <div class="rounded-lg border border-[var(--color-border)] p-4">
                        <dt class="text-xs text-[var(--color-muted)]">Kembalian</dt>
                        <dd class="mt-1 font-bold">{{ rupiah($order->payment->change_amount) }}</dd>
                    </div>
                </dl>
                @if ($order->payment->reference)
                    <p class="mt-3 text-sm text-[var(--color-muted)]">Referensi: {{ $order->payment->reference }}</p>
                @endif
            </x-card>
        @endif

        <x-card>
            <h2 class="text-lg font-bold">Riwayat Status</h2>
            <ol class="mt-4 space-y-3">
                @foreach ($timeline as $event)
                    <li class="flex gap-3 border-b border-[var(--color-border)] pb-3 last:border-0 last:pb-0">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[var(--color-border)] text-xs font-bold" aria-hidden="true">
                            {{ $event['icon'] }}
                        </span>
                        <div>
                            <p class="text-sm font-semibold">{{ $event['label'] }}</p>
                            <p class="text-xs text-[var(--color-muted)]">
                                {{ $event['time']?->copy()->setTimezone('Asia/Jakarta')->translatedFormat('l, d M Y H:i') ?? '-' }} WIB
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Aksi</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @if ($canReprint)
                    <a
                        href="{{ route('kasir.riwayat.reprint', $order) }}"
                        target="_blank"
                        rel="noopener"
                        @click.prevent="if (!online) return"
                        :aria-disabled="!online"
                        data-critical
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-5 text-sm font-semibold"
                    >
                        Cetak Ulang (SALINAN)
                    </a>
                @endif

                @if ($canCancelPending)
                    <form method="POST" action="{{ route('kasir.orders.cancel', $order) }}" onsubmit="return confirm('Batalkan order ini?')">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            :disabled="!online"
                            data-critical
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border-2 border-[var(--color-border)] px-5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span x-text="!online ? 'Tidak terhubung' : '[XX] Batalkan Order Menunggu Bayar'"></span>
                        </button>
                    </form>
                @endif
            </div>

            @if ($canCancelPaid)
                <div x-data="{ open: false }" class="mt-5">
                    <button
                        type="button"
                        @click="if (online) open = true"
                        :disabled="!online"
                        data-critical
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border-2 border-[var(--color-border)] px-5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span x-text="!online ? 'Tidak terhubung' : '[XX] Batalkan Order Lunas'"></span>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        role="region"
                        aria-label="Konfirmasi pembatalan order lunas"
                        class="mt-4 rounded-lg border-2 border-[var(--color-border)] p-4"
                    >
                        <p class="font-bold">Konfirmasi pembatalan</p>
                        <p class="mt-1 text-sm text-[var(--color-muted)]">
                            Order lunas yang dibatalkan tidak dihitung lagi di rekap dan kas seharusnya.
                        </p>

                        <form method="POST" action="{{ route('kasir.riwayat.cancel', $order) }}" class="mt-4 space-y-3">
                            @csrf
                            <label for="cancel-reason" class="block text-sm font-semibold">
                                Alasan wajib
                                <textarea
                                    id="cancel-reason"
                                    name="reason"
                                    rows="3"
                                    minlength="5"
                                    maxlength="255"
                                    required
                                    class="mt-1 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-3 text-sm"
                                    placeholder="mis. Pelanggan membatalkan pesanan"
                                >{{ old('reason') }}</textarea>
                            </label>

                            <label class="flex min-h-11 items-start gap-3 text-sm font-semibold">
                                <input type="checkbox" name="confirm" value="1" required class="mt-1 h-5 w-5">
                                <span>Saya sudah memastikan alasan dan ingin membatalkan order lunas ini.</span>
                            </label>

                            @error('reason')
                                <p class="text-sm font-semibold">{{ $message }}</p>
                            @enderror
                            @error('confirm')
                                <p class="text-sm font-semibold">{{ $message }}</p>
                            @enderror

                            <div class="flex flex-wrap gap-3">
                                <button
                                    type="submit"
                                    :disabled="!online"
                                    data-critical
                                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)] disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <span x-text="!online ? 'Tidak terhubung' : 'Ya, Batalkan'"></span>
                                </button>
                                <button type="button" @click="open = false" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-5 text-sm font-semibold">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            @unless ($canReprint || $canCancelPending || $canCancelPaid)
                <p class="mt-3 text-sm text-[var(--color-muted)]">Tidak ada aksi yang tersedia untuk order ini.</p>
            @endunless
        </x-card>
    </div>
</x-layouts.app>
