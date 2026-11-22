<x-layouts.app title="Pemesanan Kasir">
    @php
        $appDataJson = \Illuminate\Support\Js::from($appData);
    @endphp

    <div x-data="kasirApp({!! $appDataJson !!})" class="space-y-5">
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Kasir</p>
                    <h1 class="mt-1 text-2xl font-bold">Pemesanan</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        Shift dibuka {{ $shift->opened_at->format('H:i') }} · {{ tanggal_id($shift->business_date) }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg border border-[var(--color-border)] px-3 py-2 text-sm font-semibold">
                        Modal awal: {{ rupiah($shift->opening_cash) }}
                    </span>
                    <a href="{{ route('kasir.closing.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold">
                        Tutup Shift
                    </a>
                </div>
            </div>
        </x-card>

        @if ($errors->any())
            <x-state.error message="Periksa kembali pesanan:">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-state.error>
        @endif

        <form method="POST" action="{{ route('kasir.orders.store') }}" @submit="submitOrder()">
            @csrf
            <input type="hidden" name="client_token" :value="clientToken" value="{{ $appData['clientToken'] }}">
            <input type="hidden" name="cart" :value="JSON.stringify(cart)">
            <input type="hidden" name="order_type" :value="orderType">
            <input type="hidden" name="table_label" :value="orderType === 'dine_in' ? tableLabel : ''">
            <input type="hidden" name="customer_name" :value="orderType === 'takeaway' ? customerName : ''">
            <input type="hidden" name="note" :value="note">

            <div class="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
                <div class="min-w-0 space-y-4">
                    <x-card>
                        <x-input label="Cari menu" name="menu_search" placeholder="Nama atau kode produk" x-model="search" />

                        <div class="mt-3 flex gap-2 overflow-x-auto pb-1" aria-label="Filter kategori">
                            <button
                                type="button"
                                @click="activeCategory = ''"
                                class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold"
                                :class="activeCategory === '' ? 'bg-[var(--color-inverse)] text-[var(--color-inverse-text)]' : ''"
                            >
                                Semua
                            </button>
                            <template x-for="category in categories" :key="category.id">
                                <button
                                    type="button"
                                    @click="activeCategory = category.id"
                                    class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold"
                                    :class="String(activeCategory) === String(category.id) ? 'bg-[var(--color-inverse)] text-[var(--color-inverse-text)]' : ''"
                                    x-text="category.name"
                                ></button>
                            </template>
                        </div>
                    </x-card>

                    <template x-if="loading">
                        <x-state.skeleton label="Memuat menu" :rows="4" />
                    </template>

                    <div
                        x-cloak
                        x-show="!loading"
                        class="grid grid-cols-2 gap-3 sm:grid-cols-3"
                    >
                        <template x-for="product in filteredProducts" :key="product.id">
                            <div class="overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)]" :class="product.soldOut ? 'opacity-60' : ''">
                                <button
                                    type="button"
                                    @click="add(product)"
                                    :disabled="product.soldOut"
                                    class="block w-full p-3 text-left disabled:cursor-not-allowed"
                                >
                                    <template x-if="product.imageUrl">
                                        <img :src="product.imageUrl" :alt="product.name" class="h-24 w-full rounded object-cover">
                                    </template>
                                    <template x-if="!product.imageUrl">
                                        <div class="flex h-24 items-center justify-center rounded border border-[var(--color-border)] bg-[var(--color-bg)] text-3xl" aria-hidden="true">☕</div>
                                    </template>
                                    <p class="mt-2 truncate font-semibold" x-text="product.name"></p>
                                    <p class="truncate text-xs text-[var(--color-muted)]" x-text="product.code || ''"></p>
                                    <p class="mt-1 font-bold" x-text="format(product.price)"></p>
                                    <span x-show="product.soldOut" class="mt-1 inline-block text-xs font-semibold">Habis</span>
                                </button>
                                <div class="flex items-center justify-center gap-2 border-t border-[var(--color-border)] p-2">
                                    <button type="button" @click="decrementProduct(product)" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-[var(--color-border)] text-lg font-bold" aria-label="Kurangi">−</button>
                                    <span class="w-8 text-center text-sm font-bold" x-text="qtyFor(product.id)"></span>
                                    <button type="button" @click="add(product)" :disabled="product.soldOut" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-[var(--color-border)] text-lg font-bold disabled:cursor-not-allowed disabled:opacity-50" aria-label="Tambah">+</button>
                                </div>
                            </div>
                        </template>

                        <template x-if="filteredProducts.length === 0">
                            <p class="col-span-full rounded-lg border border-dashed border-[var(--color-border)] p-6 text-center text-sm text-[var(--color-muted)]">
                                Menu tidak ditemukan.
                            </p>
                        </template>
                    </div>
                </div>

                <x-card class="hidden lg:block">
                    @include('kasir.partials.cart', ['mobile' => false])
                </x-card>
            </div>

            <div class="fixed inset-x-0 bottom-16 z-20 md:hidden">
                <button
                    type="button"
                    @click="cartOpen = true"
                    class="mx-3 flex min-h-14 w-[calc(100%-1.5rem)] items-center justify-between gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-4 text-sm font-semibold text-[var(--color-inverse-text)]"
                >
                    <span x-text="itemCount + ' item - ' + format(total)"></span>
                    <span>Lihat keranjang</span>
                </button>
            </div>

            <div x-cloak x-show="cartOpen" class="fixed inset-0 z-40 md:hidden">
                <div class="absolute inset-0 bg-black/50" @click="cartOpen = false"></div>
                <div class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-xl bg-[var(--color-surface)] p-4 pb-8">
                    @include('kasir.partials.cart', ['mobile' => true])
                </div>
            </div>
        </form>

        <x-card>
            <h2 class="text-lg font-bold">Menunggu bayar</h2>
            <p class="mt-1 text-sm text-[var(--color-muted)]">Order dibuat kasir ini pada shift yang sedang berjalan.</p>

            <div class="mt-4 space-y-3">
                @forelse ($pendingOrders as $order)
                    <div class="rounded-lg border border-[var(--color-border)] p-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-bold">{{ $order->order_no ? '#'.$order->order_no : '#DRAFT-'.$order->id }}</p>
                                <p class="text-sm">{{ $order->created_at->format('H:i') }} · {{ $order->items->sum('quantity') }} item</p>
                                <p class="text-sm font-semibold">{{ rupiah($order->total) }}</p>
                                <p class="mt-1 truncate text-xs text-[var(--color-muted)]">
                                    {{ $order->items->pluck('name_snapshot')->join(', ') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('kasir.payment.show', $order) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-4 text-sm font-semibold text-[var(--color-inverse-text)]">
                                    Lanjut bayar
                                </a>
                                <x-modal-confirm
                                    :title="'Batalkan order #'.$order->id.'?'"
                                    trigger="Batalkan"
                                    label="Ya, batalkan"
                                    :action="route('kasir.orders.cancel', $order)"
                                    method="PATCH"
                                >
                                    Order menunggu bayar akan dibatalkan dan dicatat di audit log.
                                </x-modal-confirm>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-[var(--color-border)] p-4 text-center text-sm text-[var(--color-muted)]">
                        Belum ada order menunggu bayar.
                    </p>
                @endforelse
            </div>
        </x-card>
    </div>
</x-layouts.app>
