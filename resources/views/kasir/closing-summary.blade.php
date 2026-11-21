@php
    $storeName = setting('store_name', config('app.name'));
    $logoPath = setting('logo_path');
    $address = setting('store_address');
    $phone = setting('store_phone');
    $footer = setting('receipt_footer');
    $closedAt = $summary['closed_at']?->copy()->setTimezone('Asia/Jakarta');
    $shift = $summary['shift'];
@endphp

<x-layouts.receipt :title="'Ringkasan Tutup Shift '.$shift->business_date">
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
            }
        </style>
    @endpush

    <div class="mx-auto w-full max-w-[320px] p-4">
        <div class="no-print mb-4 grid gap-2 sm:grid-cols-2">
            <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[var(--color-inverse)] px-4 text-sm font-semibold text-white">
                Cetak Ringkasan
            </button>
            <a href="{{ route('kasir.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold">
                Kembali ke Pemesanan
            </a>
        </div>

        <div class="receipt rounded-lg border border-[var(--color-border)] bg-white p-4 text-black">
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

            <p class="mb-2 text-center text-sm font-bold tracking-widest">RINGKASAN TUTUP SHIFT</p>

            <div class="space-y-0.5 text-xs">
                <div class="flex justify-between gap-2">
                    <span>Tanggal</span>
                    <span class="text-right">{{ tanggal_id($shift->business_date) }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Kasir</span>
                    <span class="text-right">{{ $shift->cashier?->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Dibuka</span>
                    <span>{{ $shift->opened_at->setTimezone('Asia/Jakarta')->format('H:i') }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Ditutup</span>
                    <span>{{ $closedAt?->format('H:i') ?? '-' }}</span>
                </div>
            </div>

            <hr class="my-3 border-black">

            <div class="space-y-0.5 text-xs">
                <div class="flex justify-between gap-2">
                    <span>Modal awal</span>
                    <span>{{ rupiah((int) $shift->opening_cash) }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Penjualan tunai</span>
                    <span>{{ rupiah($summary['cash_sales']) }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>QRIS</span>
                    <span>{{ rupiah($summary['qris_total']) }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Transfer</span>
                    <span>{{ rupiah($summary['transfer_total']) }}</span>
                </div>
            </div>

            <hr class="my-3 border-black">

            <div class="space-y-1 text-xs">
                @foreach ($summary['denominations'] as $row)
                    <div class="flex justify-between gap-2">
                        <span>{{ rupiah($row['denomination']) }} x {{ $row['quantity'] }}</span>
                        <span>{{ rupiah($row['subtotal']) }}</span>
                    </div>
                @endforeach
            </div>

            <hr class="my-3 border-black">

            <div class="space-y-1 text-xs font-bold">
                <div class="flex justify-between gap-2">
                    <span>Kas seharusnya</span>
                    <span>{{ rupiah($summary['expected_cash']) }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Uang fisik</span>
                    <span>{{ rupiah($summary['counted_cash']) }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Selisih ({{ $summary['variance_label'] }})</span>
                    <span>{{ rupiah(abs($summary['variance'])) }}</span>
                </div>
            </div>

            @if ($summary['variance_note'])
                <hr class="my-3 border-black">
                <p class="text-xs font-bold">CATATAN SELISIH</p>
                <p class="mt-1 break-words text-xs">{{ $summary['variance_note'] }}</p>
            @endif

            @if ($footer)
                <hr class="my-3 border-black">
                <p class="text-center text-xs">{{ $footer }}</p>
            @endif
        </div>
    </div>
</x-layouts.receipt>
