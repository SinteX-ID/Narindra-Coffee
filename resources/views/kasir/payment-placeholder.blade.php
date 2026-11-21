<x-layouts.app title="Pembayaran">
    <x-card>
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Kasir</p>
        <h1 class="mt-1 text-2xl font-bold">Pembayaran</h1>
        <p class="mt-2 text-sm text-[var(--color-muted)]">
            Order berhasil dibuat. Form pembayaran lengkap akan tersedia di Phase 5.
        </p>

        <div class="mt-6 space-y-3 rounded-lg border border-[var(--color-border)] p-4">
            <div class="flex justify-between gap-3">
                <span class="text-sm text-[var(--color-muted)]">Order</span>
                <span class="text-sm font-semibold">{{ $order->order_no ? '#'.$order->order_no : '#DRAFT-'.$order->id }}</span>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-sm text-[var(--color-muted)]">Tipe</span>
                <span class="text-sm font-semibold">
                    {{ $order->order_type->label() }}
                    @if ($order->table_label)
                        · {{ $order->table_label }}
                    @endif
                </span>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-sm text-[var(--color-muted)]">Total</span>
                <span class="text-base font-bold">{{ rupiah($order->total) }}</span>
            </div>
        </div>

        <div class="mt-4 space-y-2">
            @foreach ($order->items as $item)
                <div class="flex justify-between gap-3 text-sm">
                    <span>{{ $item->quantity }} × {{ $item->name_snapshot }}</span>
                    <span>{{ rupiah($item->line_total) }}</span>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            <a href="{{ route('kasir.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)]">
                Kembali ke pemesanan
            </a>
        </div>
    </x-card>

    <script>
        localStorage.removeItem({!! \Illuminate\Support\Js::from($storageKey) !!});
    </script>
</x-layouts.app>
