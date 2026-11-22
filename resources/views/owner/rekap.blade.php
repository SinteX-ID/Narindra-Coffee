<x-layouts.app title="Rekap Penjualan">
    @php
        $summary = $report['summary'];
        $methods = $report['methods'];
        $chart = $report['chart'];
        $products = $report['products'];
        $categories = $report['categories'];
        $shifts = $report['shifts'];
        $transactions = $report['transactions'];
        $period = $report['period'];
        $filters = $report['filters'];
    @endphp

    <div class="space-y-5">
        <x-card>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Owner</p>
                    <h1 class="mt-1 text-2xl font-bold">Rekap Penjualan</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        {{ $period['label'] }} · {{ tanggal_id($period['start']) }}
                        @if (! $period['is_single_day'])
                            – {{ tanggal_id($period['end']) }}
                        @endif
                    </p>
                </div>
                <a
                    href="{{ $exportUrl }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[var(--color-inverse)] px-5 text-sm font-semibold text-white"
                >
                    Ekspor CSV
                </a>
            </div>

            <div x-data="{ period: '{{ $filters['period'] }}' }" class="mt-5">
                <form method="GET" action="{{ route('owner.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <label class="text-sm font-semibold">
                        Periode
                        <select name="period" x-model="period" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                            <option value="today">Hari ini</option>
                            <option value="yesterday">Kemarin</option>
                            <option value="7d">7 hari terakhir</option>
                            <option value="this_month">Bulan ini</option>
                            <option value="last_month">Bulan lalu</option>
                            <option value="custom">Rentang kustom</option>
                        </select>
                    </label>

                    <div x-show="period === 'custom'" x-cloak class="grid gap-3 sm:col-span-2 lg:col-span-2 sm:grid-cols-2">
                        <label class="text-sm font-semibold">
                            Dari
                            <input type="date" name="start" value="{{ $filters['start'] }}" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                        </label>
                        <label class="text-sm font-semibold">
                            Sampai
                            <input type="date" name="end" value="{{ $filters['end'] }}" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                        </label>
                    </div>

                    <label class="text-sm font-semibold">
                        Metode
                        <select name="method" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                            <option value="">Semua metode</option>
                            @foreach (\App\Enums\PaymentMethod::cases() as $methodOption)
                                <option value="{{ $methodOption->value }}" @selected($filters['method'] === $methodOption->value)>{{ $methodOption->label() }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="text-sm font-semibold">
                        Status
                        <select name="status" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                            <option value="">Semua status</option>
                            @foreach (\App\Enums\OrderStatus::cases() as $statusOption)
                                <option value="{{ $statusOption->value }}" @selected($filters['status'] === $statusOption->value)>{{ $statusOption->label() }}</option>
                            @endforeach
                        </select>
                    </label>

                    <div class="flex items-end sm:col-span-2 lg:col-span-5">
                        <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[var(--color-inverse)] px-5 text-sm font-semibold text-white sm:w-auto">
                            Terapkan Filter
                        </button>
                    </div>
                </form>
                <p class="mt-2 text-xs text-[var(--color-muted)]">Filter metode dan status berlaku untuk daftar transaksi serta CSV.</p>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-[var(--color-border)] p-4 text-sm">
                    <p class="font-semibold">Periksa filter:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-card>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-card>
                <p class="text-xs text-[var(--color-muted)]">Omzet</p>
                <p class="mt-1 text-xl font-bold">{{ rupiah($summary['revenue']) }}</p>
                <p class="mt-1 text-xs text-[var(--color-muted)]">Order lunas, tidak dibatalkan</p>
            </x-card>
            <x-card>
                <p class="text-xs text-[var(--color-muted)]">Transaksi</p>
                <p class="mt-1 text-xl font-bold">{{ $summary['transactions'] }}</p>
                <p class="mt-1 text-xs text-[var(--color-muted)]">Rata-rata {{ rupiah($summary['average']) }}</p>
            </x-card>
            <x-card>
                <p class="text-xs text-[var(--color-muted)]">Dibatalkan</p>
                <p class="mt-1 text-xl font-bold">{{ $summary['cancelled_count'] }} order</p>
                <p class="mt-1 text-xs text-[var(--color-muted)]">{{ rupiah($summary['cancelled_value']) }} tidak dihitung</p>
            </x-card>
            <x-card>
                <p class="text-xs text-[var(--color-muted)]">Shift tercatat</p>
                <p class="mt-1 text-xl font-bold">{{ count($shifts) }}</p>
                <p class="mt-1 text-xs text-[var(--color-muted)]">Dalam periode ini</p>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-lg font-bold">Omzet {{ $chart['type'] === 'hour' ? 'per Jam' : 'per Hari' }}</h2>
            <p class="mt-1 text-sm text-[var(--color-muted)]">Grafik SVG ringan; tabel angka tersedia di bawahnya untuk pembacaan di HP.</p>
            <div class="mt-4">
                @include('owner.partials.chart', ['chart' => $chart])
            </div>
        </x-card>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-card>
                <h2 class="text-lg font-bold">Metode Pembayaran</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[360px] text-left text-sm">
                        <thead>
                            <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                                <th class="py-2 pr-3">Metode</th>
                                <th class="py-2 pr-3 text-right">Transaksi</th>
                                <th class="py-2 pr-3 text-right">Nominal</th>
                                <th class="py-2 text-right">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($methods as $method)
                                <tr class="border-b border-[var(--color-border)]">
                                    <td class="py-3 pr-3 font-semibold">{{ $method['label'] }}</td>
                                    <td class="py-3 pr-3 text-right">{{ $method['transactions'] }}</td>
                                    <td class="py-3 pr-3 text-right">{{ rupiah($method['total']) }}</td>
                                    <td class="py-3 text-right">{{ $method['percentage'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-[var(--color-muted)]">QRIS dan transfer hanya penanda metode, bukan uang laci.</p>
            </x-card>

            <x-card>
                <h2 class="text-lg font-bold">Ringkasan Kategori</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[320px] text-left text-sm">
                        <thead>
                            <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                                <th class="py-2 pr-3">Kategori</th>
                                <th class="py-2 pr-3 text-right">Qty</th>
                                <th class="py-2 text-right">Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $category)
                                <tr class="border-b border-[var(--color-border)]">
                                    <td class="py-3 pr-3 font-semibold">{{ $category['name'] }}</td>
                                    <td class="py-3 pr-3 text-right">{{ $category['quantity'] }}</td>
                                    <td class="py-3 text-right">{{ rupiah($category['revenue']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-sm text-[var(--color-muted)]">Belum ada penjualan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-lg font-bold">Produk Terlaris</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[400px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                            <th class="py-2 pr-3">#</th>
                            <th class="py-2 pr-3">Produk</th>
                            <th class="py-2 pr-3 text-right">Qty</th>
                            <th class="py-2 text-right">Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $index => $product)
                            <tr class="border-b border-[var(--color-border)]">
                                <td class="py-3 pr-3 text-[var(--color-muted)]">{{ $index + 1 }}</td>
                                <td class="py-3 pr-3 font-semibold">{{ $product['name'] }}</td>
                                <td class="py-3 pr-3 text-right">{{ $product['quantity'] }}</td>
                                <td class="py-3 text-right">{{ rupiah($product['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-sm text-[var(--color-muted)]">Belum ada penjualan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card>
            <h2 class="text-lg font-bold">Rekap Shift dan Kasir</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 pr-3">Kasir</th>
                            <th class="py-2 pr-3">Buka</th>
                            <th class="py-2 pr-3">Tutup</th>
                            <th class="py-2 pr-3 text-right">Modal</th>
                            <th class="py-2 pr-3 text-right">Tunai</th>
                            <th class="py-2 pr-3 text-right">Selisih</th>
                            <th class="py-2">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($shifts as $shift)
                            <tr class="border-b border-[var(--color-border)]">
                                <td class="py-3 pr-3">{{ tanggal_id($shift['business_date']) }}</td>
                                <td class="py-3 pr-3">{{ $shift['cashier'] }}</td>
                                <td class="py-3 pr-3">{{ $shift['opened_at']->setTimezone('Asia/Jakarta')->format('H:i') }}</td>
                                <td class="py-3 pr-3">{{ $shift['closed_at']?->setTimezone('Asia/Jakarta')->format('H:i') ?? '-' }}</td>
                                <td class="py-3 pr-3 text-right">{{ rupiah($shift['opening_cash']) }}</td>
                                <td class="py-3 pr-3 text-right">{{ rupiah($shift['cash_sales']) }}</td>
                                <td class="py-3 pr-3 text-right font-semibold">
                                    {{ $shift['variance'] === null ? '-' : rupiah($shift['variance']) }}
                                </td>
                                <td class="py-3">{{ $shift['variance_note'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-6 text-center text-sm text-[var(--color-muted)]">Belum ada shift pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold">Daftar Transaksi</h2>
                <p class="text-sm text-[var(--color-muted)]">{{ $transactions->total() }} transaksi</p>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 pr-3">No Order</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3">Metode</th>
                            <th class="py-2 pr-3">Kasir</th>
                            <th class="py-2 pr-3 text-right">Total</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $order)
                            <tr class="border-b border-[var(--color-border)]">
                                <td class="py-3 pr-3">{{ $order->business_date->toDateString() }}</td>
                                <td class="py-3 pr-3 font-semibold">#{{ $order->order_no ?? '-' }}</td>
                                <td class="py-3 pr-3">{{ $order->status->label() }}</td>
                                <td class="py-3 pr-3">{{ $order->payment?->method->label() ?? '-' }}</td>
                                <td class="py-3 pr-3">{{ $order->createdBy?->name ?? '-' }}</td>
                                <td class="py-3 pr-3 text-right">{{ rupiah($order->total) }}</td>
                                <td class="py-3 text-right">
                                    <a
                                        href="{{ route('owner.orders.show', array_merge(['order' => $order->id], $query)) }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-3 text-xs font-semibold"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-sm text-[var(--color-muted)]">Tidak ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $transactions->links() }}
            </div>
        </x-card>
    </div>
</x-layouts.app>
