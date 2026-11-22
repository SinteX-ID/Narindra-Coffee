@php
    $storeName = setting('store_name', config('app.name'));
    $logoPath = setting('logo_path');
    $address = setting('store_address');
    $phone = setting('store_phone');
    $footer = setting('receipt_footer');
    $paidAt = $order->paid_at?->copy()->setTimezone('Asia/Jakarta');
    $cashierName = $order->createdBy?->name ?? '-';
@endphp

<x-layouts.receipt :title="'Struk #'.$order->order_no">
    @push('head')
        <style>
            @@page {
                size: {{ $paperWidth }}mm auto;
                margin: 2mm;
            }

            @@media print {
                html,
                body {
                    background: #ffffff !important;
                }

                .no-print {
                    display: none !important;
                }

                .receipt {
                    width: {{ $paperWidth === 58 ? '48mm' : '72mm' }} !important;
                    max-width: none !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    border: 0 !important;
                    box-shadow: none !important;
                    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
                    font-size: {{ $paperWidth === 58 ? '9px' : '10px' }};
                    line-height: 1.3;
                }

                .receipt img {
                    max-height: 14mm !important;
                }
            }
        </style>
    @endpush

    <div class="mx-auto w-full max-w-[320px] p-4">
        <div class="receipt rounded-lg border border-[var(--color-border)] bg-white p-4 text-black">
            @if ($isCopy)
                <p class="mb-2 text-center text-sm font-bold tracking-widest">SALINAN</p>
            @endif

            <div class="text-center">
                @if ($logoPath)
                    <img src="{{ asset('storage/'.$logoPath) }}" alt="Logo {{ $storeName }}" class="mx-auto mb-2 h-12 w-12 object-contain">
                @endif
                <p class="text-base font-bold uppercase">{{ $storeName }}</p>
                @if ($address)
                    <p class="break-words">{{ $address }}</p>
                @endif
                @if ($phone)
                    <p>{{ $phone }}</p>
                @endif
            </div>

            <hr class="my-3 border-black">

            <div class="space-y-0.5">
                <div class="flex justify-between gap-2">
                    <span>No. Order</span>
                    <span class="font-bold">#{{ $order->order_no }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Waktu</span>
                    <span class="text-right">{{ $paidAt?->translatedFormat('l, d M Y H:i') }} WIB</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Kasir</span>
                    <span class="text-right">{{ $cashierName }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Tipe</span>
                    <span>{{ $order->order_type->label() }}</span>
                </div>
                @if ($order->table_label)
                    <div class="flex justify-between gap-2">
                        <span>Meja</span>
                        <span>{{ $order->table_label }}</span>
                    </div>
                @endif
                @if ($order->customer_name)
                    <div class="flex justify-between gap-2">
                        <span>Pelanggan</span>
                        <span>{{ $order->customer_name }}</span>
                    </div>
                @endif
                @if ($order->note)
                    <p class="pt-1">Catatan: {{ $order->note }}</p>
                @endif
            </div>

            <hr class="my-3 border-black">

            <div class="space-y-2">
                @foreach ($order->items as $item)
                    <div>
                        <p class="font-semibold">{{ $item->quantity }} × {{ $item->name_snapshot }}</p>
                        @if ($item->note)
                            <p class="pl-3">* {{ $item->note }}</p>
                        @endif
                        <div class="flex justify-between">
                            <span>{{ rupiah($item->price_snapshot) }}</span>
                            <span>{{ rupiah($item->line_total) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <hr class="my-3 border-black">

            <div class="space-y-1">
                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <span>{{ rupiah($order->subtotal) }}</span>
                </div>
                <div class="flex justify-between text-sm font-bold">
                    <span>TOTAL</span>
                    <span>{{ rupiah($order->total) }}</span>
                </div>
            </div>

            <hr class="my-3 border-black">

            <div class="space-y-1">
                <div class="flex justify-between">
                    <span>Metode</span>
                    <span>{{ $order->payment->method->label() }}</span>
                </div>
                @if ($order->payment->method === \App\Enums\PaymentMethod::Tunai)
                    <div class="flex justify-between">
                        <span>Uang diterima</span>
                        <span>{{ rupiah($order->payment->amount_tendered) }}</span>
                    </div>
                    <div class="flex justify-between font-bold">
                        <span>Kembalian</span>
                        <span>{{ rupiah($order->payment->change_amount) }}</span>
                    </div>
                @endif
                @if ($order->payment->reference)
                    <div class="flex justify-between gap-2">
                        <span>Referensi</span>
                        <span class="text-right">{{ $order->payment->reference }}</span>
                    </div>
                @endif
            </div>

            @if ($footer)
                <hr class="my-3 border-black">
                <p class="text-center">{{ $footer }}</p>
            @endif
        </div>

        <div class="no-print mt-4 flex flex-col gap-2 sm:flex-row">
            <x-button onclick="window.print()" class="flex-1">Cetak Struk</x-button>
            <a href="{{ route('kasir.index') }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-5 text-sm font-semibold">
                Pesanan Baru
            </a>
        </div>
    </div>

    @if ($autoPrint)
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif

    @if ($cartStorageKey)
        <script>
            localStorage.removeItem({!! \Illuminate\Support\Js::from($cartStorageKey) !!});
        </script>
    @endif
</x-layouts.receipt>