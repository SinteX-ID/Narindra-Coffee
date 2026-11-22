<x-layouts.app title="Detail Order">
    @php
        $payment = $order->payment;
        $paidAt = $payment?->paid_at?->copy()->setTimezone('Asia/Jakarta');
    @endphp

    <div class="space-y-5">
        <x-card>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Owner</p>
                    <h1 class="mt-1 text-2xl font-bold">Detail Order #{{ $order->order_no ?? '-' }}</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        {{ tanggal_id($order->business_date) }} · {{ $order->status->label() }}
                    </p>
                </div>
                <a
                    href="{{ route('owner.index', $query) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold"
                >
                    Kembali ke Rekap
                </a>
            </div>
        </x-card>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-card>
                <h2 class="text-lg font-bold">Informasi Order</h2>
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
                        <dt class="text-[var(--color-muted)]">Metode bayar</dt>
                        <dd class="font-semibold">{{ $payment?->method->label() ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-[var(--color-border)] pb-2">
                        <dt class="text-[var(--color-muted)]">Dibayar</dt>
                        <dd class="font-semibold">{{ $paidAt?->format('H:i') ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 font-bold">
                        <dt>Total</dt>
                        <dd>{{ rupiah($order->total) }}</dd>
                    </div>
                </dl>

                @if ($order->note)
                    <p class="mt-4 rounded-lg border border-[var(--color-border)] p-3 text-sm">
                        <span class="font-semibold">Catatan:</span> {{ $order->note }}
                    </p>
                @endif

                @if ($order->cancel_reason)
                    <p class="mt-3 rounded-lg border border-[var(--color-border)] p-3 text-sm">
                        <span class="font-semibold">Alasan batal:</span> {{ $order->cancel_reason }}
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

        @if ($payment)
            <x-card>
                <h2 class="text-lg font-bold">Pembayaran</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-lg border border-[var(--color-border)] p-4">
                        <dt class="text-xs text-[var(--color-muted)]">Total tagihan</dt>
                        <dd class="mt-1 font-bold">{{ rupiah($payment->amount_due) }}</dd>
                    </div>
                    <div class="rounded-lg border border-[var(--color-border)] p-4">
                        <dt class="text-xs text-[var(--color-muted)]">Uang diterima</dt>
                        <dd class="mt-1 font-bold">{{ rupiah($payment->amount_tendered) }}</dd>
                    </div>
                    <div class="rounded-lg border border-[var(--color-border)] p-4">
                        <dt class="text-xs text-[var(--color-muted)]">Kembalian</dt>
                        <dd class="mt-1 font-bold">{{ rupiah($payment->change_amount) }}</dd>
                    </div>
                </dl>
                @if ($payment->reference)
                    <p class="mt-3 text-sm text-[var(--color-muted)]">Referensi: {{ $payment->reference }}</p>
                @endif
            </x-card>
        @endif
    </div>
</x-layouts.app>
