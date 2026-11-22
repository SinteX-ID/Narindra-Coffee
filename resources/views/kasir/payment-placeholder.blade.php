<x-layouts.app title="Pembayaran">
    @php
        $appData = [
            'total' => $order->total,
            'denominations' => $denominations,
            'initialAmount' => old('amount_tendered'),
            'oldMethod' => old('method', 'tunai'),
            'oldReference' => old('reference', ''),
        ];
        $appDataJson = \Illuminate\Support\Js::from($appData);
    @endphp

    <div x-data="paymentApp({!! $appDataJson !!})" class="mx-auto max-w-xl space-y-4">
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Kasir</p>
            <h1 class="mt-1 text-2xl font-bold">Pembayaran</h1>
            <p class="mt-1 text-sm text-[var(--color-muted)]">
                Selesaikan order sebelum masuk antrean barista.
            </p>
        </x-card>

        @if ($errors->any())
            <x-card>
                <p class="text-sm font-semibold">Periksa kembali pembayaran:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        @if (session('error'))
            <x-state.error :message="session('error')" />
        @endif

        <x-card>
            <h2 class="text-lg font-bold">Ringkasan order</h2>
            <div class="mt-3 space-y-2">
                @foreach ($order->items as $item)
                    <div class="flex justify-between gap-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $item->quantity }} × {{ $item->name_snapshot }}</p>
                            @if ($item->note)
                                <p class="text-xs text-[var(--color-muted)]">* {{ $item->note }}</p>
                            @endif
                        </div>
                        <span>{{ rupiah($item->line_total) }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 space-y-1 border-t border-[var(--color-border)] pt-4">
                <div class="flex justify-between gap-3 text-sm">
                    <span class="text-[var(--color-muted)]">Tipe</span>
                    <span class="text-right font-semibold">
                        {{ $order->order_type->label() }}
                        @if ($order->table_label)
                            · {{ $order->table_label }}
                        @elseif ($order->customer_name)
                            · {{ $order->customer_name }}
                        @endif
                    </span>
                </div>
                @if ($order->note)
                    <p class="text-sm">Catatan: {{ $order->note }}</p>
                @endif
                <div class="flex justify-between pt-2 text-base font-bold">
                    <span>Total</span>
                    <span>{{ rupiah($order->total) }}</span>
                </div>
            </div>
        </x-card>

        <form method="POST" action="{{ route('kasir.payment.store', $order) }}" @submit="submit()">
            @csrf
            <input type="hidden" name="method" :value="method">

            <x-card>
                <h2 class="text-lg font-bold">Metode pembayaran</h2>
                <div class="mt-3 grid grid-cols-3 gap-2">
                    @foreach ([
                        ['tunai', 'Rp', 'Tunai'],
                        ['qris', 'QR', 'QRIS'],
                        ['transfer', 'TF', 'Transfer'],
                    ] as [$value, $icon, $label])
                        <button
                            type="button"
                            @click="setMethod('{{ $value }}')"
                            :aria-pressed="method === '{{ $value }}'"
                            class="flex min-h-14 flex-col items-center justify-center gap-0.5 rounded-lg border border-[var(--color-border)] px-2 text-xs font-semibold"
                            :class="method === '{{ $value }}' ? 'bg-[var(--color-inverse)] text-[var(--color-inverse-text)]' : ''"
                        >
                            <span class="text-base" aria-hidden="true">{{ $icon }}</span>
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>

                <template x-if="method === 'tunai'">
                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="amount_tendered_display" class="block text-sm font-semibold">Uang diterima</label>
                            <input
                                id="amount_tendered_display"
                                type="text"
                                inputmode="numeric"
                                class="mt-1.5 min-h-12 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-lg font-bold"
                                placeholder="0"
                                x-model="display"
                                @input="onInput()"
                            >
                            <input type="hidden" name="amount_tendered" :value="amount">
                        </div>

                        <div class="flex justify-between gap-3 rounded-lg border border-[var(--color-border)] p-3">
                            <span class="text-sm font-semibold">Kembalian</span>
                            <span class="text-base font-bold" x-text="format(change)"></span>
                        </div>

                        <div>
                            <p class="text-sm font-semibold">Pecahan cepat</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <button type="button" @click="setAmount(total)" class="min-h-11 rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold">
                                    Uang pas
                                </button>
                                <template x-for="value in denominations" :key="value">
                                    <button type="button" @click="setAmount(value)" class="min-h-11 rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold" x-text="format(value)"></button>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2" role="group" aria-label="Keypad numerik">
                            @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', '000', '0', 'del'] as $key)
                                <button
                                    type="button"
                                    @click="press(@json($key))"
                                    class="min-h-14 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] text-lg font-semibold"
                                    aria-label="{{ $key === 'del' ? 'Hapus' : $key }}"
                                >
                                    {{ $key === 'del' ? '⌫' : $key }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </template>

                <template x-if="method !== 'tunai'">
                    <div class="mt-5 space-y-3">
                        <p class="rounded-lg border border-[var(--color-border)] p-3 text-sm">
                            Pembayaran dicatat sebagai penanda metode. Total kembalian otomatis bernilai Rp 0.
                        </p>
                        <div>
                            <label for="reference" class="block text-sm font-semibold">Nomor referensi (opsional)</label>
                            <input
                                id="reference"
                                type="text"
                                name="reference"
                                maxlength="80"
                                class="mt-1.5 min-h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm"
                                placeholder="mis. QR-12345"
                                x-model="reference"
                            >
                        </div>
                    </div>
                </template>

                <button
                    type="submit"
                    :disabled="!online || !canSubmit"
                    data-critical
                    class="mt-6 inline-flex min-h-12 w-full items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span x-text="!online ? 'Tidak terhubung' : (busy ? 'Memproses...' : (method === 'tunai' ? 'Bayar Sekarang' : 'Tandai Lunas'))"></span>
                </button>
            </x-card>
        </form>
    </div>
</x-layouts.app>