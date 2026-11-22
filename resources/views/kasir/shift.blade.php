<x-layouts.app title="Buka Shift">
    <x-card>
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Kasir</p>
        <h1 class="mt-1 text-2xl font-bold">Buka Shift</h1>
        <p class="mt-2 text-sm text-[var(--color-muted)]">
            Masukkan modal awal laci. Hari bisnis dihitung dari tanggal shift dibuka.
        </p>

        <form
            method="POST"
            action="{{ route('kasir.shift.store') }}"
            class="mt-6 max-w-md"
            x-data='cashInput({!! \Illuminate\Support\Js::from(old('opening_cash')) !!})'
        >
            @csrf

            <x-input label="Modal awal" name="opening_cash_display" :value="old('opening_cash')" placeholder="0" inputmode="numeric" x-model="display" @input="onInput()" />
            <input type="hidden" name="opening_cash" :value="amount" value="{{ old('opening_cash', 0) }}">
            @error('opening_cash')
                <p class="mt-2 text-sm font-medium">{{ $message }}</p>
            @enderror

            <div class="mt-4 grid grid-cols-3 gap-2" aria-label="Keypad numerik">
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

            <div class="mt-6">
                <x-button type="submit" x-bind:disabled="!online" data-critical class="w-full">Buka shift</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
