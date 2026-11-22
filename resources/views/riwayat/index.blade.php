<x-layouts.app title="Riwayat Order">
    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Riwayat</p>
                <h1 class="mt-1 text-2xl font-bold">Riwayat Order</h1>
                <p class="mt-1 text-sm text-[var(--color-muted)]">
                    {{ auth()->user()->role->value === 'kasir' ? 'Order yang Anda buat.' : 'Semua order yang tercatat.' }}
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('kasir.riwayat.index') }}" class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="text-sm font-semibold">
                Dari
                <input type="date" name="start" value="{{ $filters['start'] }}" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
            </label>
            <label class="text-sm font-semibold">
                Sampai
                <input type="date" name="end" value="{{ $filters['end'] }}" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
            </label>
            <label class="text-sm font-semibold">
                Status
                <select name="status" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">
                Metode
                <select name="method" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                    <option value="">Semua metode</option>
                    @foreach ($methods as $method)
                        <option value="{{ $method->value }}" @selected($filters['method'] === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </select>
            </label>

            @if ($cashiers->isNotEmpty())
                <label class="text-sm font-semibold">
                    Kasir
                    <select name="cashier" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                        <option value="">Semua kasir</option>
                        @foreach ($cashiers as $cashier)
                            <option value="{{ $cashier->id }}" @selected((string) $filters['cashier'] === (string) $cashier->id)>{{ $cashier->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <label class="text-sm font-semibold">
                Cari
                <input
                    type="search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="No order atau meja"
                    class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm"
                >
            </label>

            <div class="flex items-end sm:col-span-2 lg:col-span-2">
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)] sm:w-auto">
                    Terapkan Filter
                </button>
            </div>
        </form>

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

    <x-card>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold">Daftar Order</h2>
            <p class="text-sm text-[var(--color-muted)]">{{ $orders->total() }} order</p>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead>
                    <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                        <th class="py-2 pr-3">Tanggal</th>
                        <th class="py-2 pr-3">No Order</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3">Metode</th>
                        <th class="py-2 pr-3">Kasir</th>
                        <th class="py-2 pr-3">Meja/Pelanggan</th>
                        <th class="py-2 pr-3 text-right">Total</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="border-b border-[var(--color-border)]">
                            <td class="py-3 pr-3">{{ $order->business_date->toDateString() }}</td>
                            <td class="py-3 pr-3 font-semibold">#{{ $order->order_no ?? '-' }}</td>
                            <td class="py-3 pr-3">{{ $order->status->label() }}</td>
                            <td class="py-3 pr-3">{{ $order->payment?->method->label() ?? '-' }}</td>
                            <td class="py-3 pr-3">{{ $order->createdBy?->name ?? '-' }}</td>
                            <td class="py-3 pr-3">{{ $order->table_label ? 'Meja '.$order->table_label : ($order->customer_name ?: '-') }}</td>
                            <td class="py-3 pr-3 text-right">{{ rupiah($order->total) }}</td>
                            <td class="py-3 text-right">
                                <a
                                    href="{{ route('kasir.riwayat.show', array_merge(['order' => $order->id], request()->query())) }}"
                                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-3 text-xs font-semibold"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-sm text-[var(--color-muted)]">Tidak ada order.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $orders->links() }}
        </div>
    </x-card>
</x-layouts.app>
