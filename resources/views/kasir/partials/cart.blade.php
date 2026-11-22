@php
    $mobile = $mobile ?? false;
    $idPrefix = $mobile ? 'cart-mobile-' : 'cart-desktop-';
@endphp

<div class="space-y-4 {{ $mobile ? '' : 'lg:sticky lg:top-20' }}">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold">Keranjang</h2>
            <p class="text-xs text-[var(--color-muted)]" x-text="itemCount + ' item'"></p>
        </div>
        @if ($mobile)
            <button type="button" @click="cartOpen = false" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border)]" aria-label="Tutup keranjang">
                ✕
            </button>
        @endif
    </div>

    <div class="space-y-3">
        <template x-if="cart.length === 0">
            <p class="rounded-lg border border-dashed border-[var(--color-border)] p-4 text-center text-sm text-[var(--color-muted)]">
                Belum ada item. Ketuk menu untuk menambah.
            </p>
        </template>

        <template x-for="(item, index) in cart" :key="item.productId">
            <div class="rounded-lg border border-[var(--color-border)] p-3">
                <div class="flex gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold" x-text="item.name"></p>
                        <p class="text-sm" x-text="format(item.currentPrice)"></p>
                        <p x-show="item.priceChanged" class="mt-1 text-xs font-semibold">Harga berubah</p>
                        <p x-show="!item.available" class="mt-1 text-xs font-semibold">Sekarang tidak tersedia</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" @click="decrement(index)" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-[var(--color-border)] text-lg font-bold" aria-label="Kurangi">−</button>
                        <span class="w-8 text-center text-sm font-bold" x-text="item.qty"></span>
                        <button type="button" @click="increment(index)" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-[var(--color-border)] text-lg font-bold" aria-label="Tambah">+</button>
                    </div>
                </div>
                <input
                    type="text"
                    class="mt-3 min-h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm"
                    placeholder="Catatan item, mis. less sugar"
                    maxlength="200"
                    aria-label="Catatan item"
                    x-model="item.note"
                    @change="persist()"
                >
            </div>
        </template>
    </div>

    <div class="space-y-3 border-t border-[var(--color-border)] pt-4">
        <p id="{{ $idPrefix }}order-type-label" class="text-sm font-semibold">Tipe pesanan</p>
        <div class="grid grid-cols-2 gap-2" role="group" aria-labelledby="{{ $idPrefix }}order-type-label">
            <label for="{{ $idPrefix }}dine-in" class="flex min-h-11 cursor-pointer items-center justify-center rounded-lg border border-[var(--color-border)] px-3 text-sm font-semibold">
                <input id="{{ $idPrefix }}dine-in" name="{{ $idPrefix }}order_type" type="radio" value="dine_in" x-model="orderType" class="mr-2 h-4 w-4">
                Dine-in
            </label>
            <label for="{{ $idPrefix }}takeaway" class="flex min-h-11 cursor-pointer items-center justify-center rounded-lg border border-[var(--color-border)] px-3 text-sm font-semibold">
                <input id="{{ $idPrefix }}takeaway" name="{{ $idPrefix }}order_type" type="radio" value="takeaway" x-model="orderType" class="mr-2 h-4 w-4">
                Takeaway
            </label>
        </div>

        <template x-if="orderType === 'dine_in'">
            <div>
                <label for="{{ $idPrefix }}table_label" class="block text-sm font-semibold">Nomor / nama meja</label>
                <input
                    id="{{ $idPrefix }}table_label"
                    type="text"
                    class="mt-1.5 min-h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm"
                    placeholder="mis. Meja 3"
                    maxlength="40"
                    x-model="tableLabel"
                >
            </div>
        </template>

        <template x-if="orderType === 'takeaway'">
            <div>
                <label for="{{ $idPrefix }}customer_name" class="block text-sm font-semibold">Nama pelanggan (opsional)</label>
                <input
                    id="{{ $idPrefix }}customer_name"
                    type="text"
                    class="mt-1.5 min-h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm"
                    placeholder="mis. Bu Sari"
                    maxlength="80"
                    x-model="customerName"
                >
            </div>
        </template>

        <div>
            <label for="{{ $idPrefix }}note" class="block text-sm font-semibold">Catatan order</label>
            <textarea
                id="{{ $idPrefix }}note"
                rows="2"
                maxlength="500"
                class="mt-1.5 min-h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm"
                placeholder="Catatan untuk dapur atau kasir"
                x-model="note"
            ></textarea>
        </div>
    </div>

    <div class="space-y-1 border-t border-[var(--color-border)] pt-4 text-sm">
        <div class="flex justify-between">
            <span class="text-[var(--color-muted)]">Subtotal</span>
            <span x-text="format(subtotal)"></span>
        </div>
        <div class="flex justify-between text-base font-bold">
            <span>Total</span>
            <span x-text="format(total)"></span>
        </div>
    </div>

    <p x-show="notice" x-text="notice" role="status" aria-live="polite" class="text-sm font-semibold"></p>
    <p x-show="errorMessage" x-text="errorMessage" role="alert" class="text-sm font-semibold"></p>

    <button
        type="submit"
        :disabled="!online || busy || cart.length === 0"
        data-critical
        class="inline-flex min-h-12 w-full items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)] disabled:cursor-not-allowed disabled:opacity-50"
    >
        <span x-text="!online ? 'Tidak terhubung' : (busy ? 'Memproses...' : 'Lanjut ke Pembayaran')"></span>
    </button>
</div>
