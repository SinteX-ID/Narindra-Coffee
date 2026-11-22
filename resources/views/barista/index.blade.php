@php
    $appData = [
        'payload' => $payload,
        'canManage' => $canManage,
        'pollInterval' => $pollInterval,
        'soundUrl' => $soundUrl,
        'ordersUrl' => $ordersUrl,
        'startUrlTemplate' => $startUrlTemplate,
        'finishUrlTemplate' => $finishUrlTemplate,
        'csrfToken' => $csrfToken,
    ];
    $appDataJson = \Illuminate\Support\Js::from($appData);
@endphp

<x-layouts.app title="Daftar Pesanan">
    <div x-data="baristaApp({!! $appDataJson !!})" class="mx-auto max-w-6xl space-y-4">
        <x-card>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Barista</p>
                    <h1 class="mt-1 text-2xl font-bold">Daftar pesanan</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]" x-text="'Hari bisnis: ' + payload.business_date"></p>
                </div>

                <button
                    type="button"
                    @click="soundEnabled ? disableSound() : enableSound()"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-4 text-sm font-semibold"
                >
                    <span x-text="soundEnabled ? '[x] Suara aktif' : '[ ] Aktifkan suara'"></span>
                </button>
            </div>

            <p class="mt-2 text-xs text-[var(--color-muted)]" x-show="soundNotice" x-text="soundNotice" x-cloak></p>
            <p class="mt-2 text-xs font-semibold" x-text="canManage ? 'Mode barista: status dapat diubah.' : 'Mode lihat saja.'"></p>
        </x-card>

        <div
            x-show="offline"
            x-cloak
            role="status"
            class="rounded-lg border-2 border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-sm font-bold"
        >
            [!] Tidak terhubung, mencoba lagi
        </div>

        <div
            x-show="conflictMessage"
            x-cloak
            role="alert"
            class="rounded-lg border-2 border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-sm font-semibold"
            x-text="conflictMessage"
        ></div>

        <template x-if="booting">
            <x-state.skeleton label="Memuat daftar pesanan" :rows="3" />
        </template>

        <template x-if="offline && activeOrders.length === 0">
            <x-state.error message="Tidak terhubung ke server. Data terakhir tetap ditampilkan." />
        </template>

        <template x-if="cancelledOrders.length > 0">
            <x-card>
                <h2 class="text-lg font-bold">[XX] Order dibatalkan</h2>
                <div class="mt-3 space-y-3">
                    <template x-for="order in cancelledOrders" :key="order.id">
                        <div class="rounded-lg border-2 border-[var(--color-border)] p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xl font-bold" x-text="'#' + order.order_no"></p>
                                    <p class="text-sm"><span x-text="locationLabel(order)"></span></p>
                                </div>
                                <span class="inline-flex min-h-8 items-center gap-2 rounded-full border border-[var(--color-border)] px-3 text-xs font-bold">
                                    <span aria-hidden="true">XX</span>
                                    <span>DIBATALKAN</span>
                                </span>
                            </div>
                            <p class="mt-3 text-sm">
                                <span class="font-bold">Alasan:</span>
                                <span x-text="order.cancel_reason || 'Tidak ada alasan'"></span>
                            </p>
                            <button
                                type="button"
                                @click="acknowledge(order)"
                                class="mt-3 inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)]"
                            >
                                Mengerti
                            </button>
                        </div>
                    </template>
                </div>
            </x-card>
        </template>

        <x-card>
            <label for="barista-search" class="block text-sm font-semibold">Cari nomor order atau meja</label>
            <input
                id="barista-search"
                type="search"
                x-model="search"
                placeholder="mis. 0003 atau Meja 2"
                class="mt-1.5 min-h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm"
            >
        </x-card>

        <div role="tablist" aria-label="Status pesanan" class="grid grid-cols-3 gap-2">
            @foreach ([
                ['antre', 'ANTRE', '[]'],
                ['proses', 'PROSES', '>>'],
                ['selesai', 'SELESAI', 'OK'],
            ] as [$tab, $label, $icon])
                <button
                    type="button"
                    role="tab"
                    id="tab-{{ $tab }}"
                    aria-controls="order-panels"
                    :aria-selected="activeTab === '{{ $tab }}'"
                    :tabindex="activeTab === '{{ $tab }}' ? 0 : -1"
                    @click="switchTab('{{ $tab }}')"
                    :class="activeTab === '{{ $tab }}' ? 'bg-[var(--color-inverse)] text-[var(--color-inverse-text)]' : ''"
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-2 text-xs font-bold sm:text-sm"
                >
                    <span class="flex items-center gap-1.5">
                        <span aria-hidden="true">{{ $icon }}</span>
                        <span>{{ $label }}</span>
                    </span>
                    <span class="text-lg" x-text="counts.{{ $tab }}"></span>
                </button>
            @endforeach
        </div>

        <div
            x-cloak
            x-show="!booting"
            role="tabpanel"
            id="order-panels"
            :aria-labelledby="'tab-' + activeTab"
            tabindex="0"
            class="grid gap-4 md:grid-cols-2 lg:grid-cols-3"
        >
            <template x-for="order in activeOrders" :key="order.id">
                <article class="flex flex-col rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs uppercase tracking-widest text-[var(--color-muted)]">No. Order</p>
                            <p class="text-3xl font-bold" x-text="'#' + order.order_no"></p>
                        </div>
                        <span class="inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-full border border-[var(--color-border)] px-3 text-xs font-bold">
                            <span aria-hidden="true" x-text="statusIcon(order.status)"></span>
                            <span x-text="order.status_label"></span>
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-semibold">
                        <span x-text="order.order_type_label"></span>
                        <span aria-hidden="true">·</span>
                        <span x-text="locationLabel(order)"></span>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-[var(--color-border)] p-3">
                        <div>
                            <p class="text-xs text-[var(--color-muted)]">Waktu berjalan</p>
                            <p class="text-2xl font-bold tabular-nums" x-text="elapsedLabel(order)"></p>
                        </div>
                        <template x-if="isLate(order)">
                            <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full border-2 border-[var(--color-border)] px-3 text-xs font-bold">
                                <span aria-hidden="true">!</span>
                                <span>Terlambat</span>
                            </span>
                        </template>
                    </div>

                    <template x-if="order.note">
                        <div class="mt-3 rounded-lg border-l-4 border-[var(--color-border)] bg-[var(--color-bg)] p-3">
                            <p class="text-xs font-bold">CATATAN ORDER</p>
                            <p class="mt-0.5 text-sm font-semibold" x-text="order.note"></p>
                        </div>
                    </template>

                    <div class="mt-4 space-y-2">
                        <template x-for="(item, index) in order.items" :key="index">
                            <div class="flex gap-3 rounded-lg border border-[var(--color-border)] p-3">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[var(--color-inverse)] text-lg font-bold text-[var(--color-inverse-text)]" x-text="item.qty"></div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-base font-semibold" x-text="item.name"></p>
                                    <template x-if="item.note">
                                        <p class="mt-1 text-sm font-semibold">* <span x-text="item.note"></span></p>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4">
                        <template x-if="canManage && order.status === 'antre'">
                            <button
                                type="button"
                                @click="transition(order, 'start')"
                                :disabled="!online || busyId === order.id"
                                data-critical
                                class="inline-flex min-h-12 w-full items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-bold text-[var(--color-inverse-text)] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span x-text="!online ? 'Tidak terhubung' : (busyId === order.id ? 'Memproses...' : 'Proses Pesanan')"></span>
                            </button>
                        </template>

                        <template x-if="canManage && order.status === 'proses'">
                            <button
                                type="button"
                                @click="transition(order, 'finish')"
                                :disabled="!online || busyId === order.id"
                                data-critical
                                class="inline-flex min-h-12 w-full items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-bold text-[var(--color-inverse-text)] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span x-text="!online ? 'Tidak terhubung' : (busyId === order.id ? 'Memproses...' : 'Selesai')"></span>
                            </button>
                        </template>

                        <template x-if="!canManage || (order.status !== 'antre' && order.status !== 'proses')">
                            <p class="text-center text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Tanpa aksi</p>
                        </template>
                    </div>
                </article>
            </template>

            <div
                x-show="activeOrders.length === 0"
                x-cloak
                class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-surface)] p-8 text-center md:col-span-2 lg:col-span-3"
            >
                <p class="text-lg font-bold" x-text="activeTab === 'antre' ? 'Belum ada order antre.' : (activeTab === 'proses' ? 'Belum ada order diproses.' : 'Belum ada order selesai.')"></p>
                <p class="mt-1 text-sm text-[var(--color-muted)]">Data akan muncul otomatis saat ada perubahan.</p>
            </div>
        </div>
    </div>
</x-layouts.app>