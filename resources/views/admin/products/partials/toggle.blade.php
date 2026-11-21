<div x-data="{ id: {{ $product->id }}, soldOut: @json($product->is_sold_out), busy: false, error: '' }" class="inline-flex flex-col items-start">
    <button
        type="button"
        :disabled="busy"
        @click="async () => {
            busy = true;
            error = '';
            try {
                const token = document.querySelector('meta[name=csrf-token]').getAttribute('content');
                const response = await fetch('/admin/products/' + id + '/sold-out', {
                    method: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                });
                if (!response.ok) {
                    throw new Error('Gagal memperbarui status.');
                }
                const data = await response.json();
                soldOut = data.is_sold_out;
            } catch (exception) {
                error = exception.message;
            }
            busy = false;
        }"
        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-4 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-50"
    >
        <span x-text="soldOut ? 'Habis' : 'Tersedia'"></span>
    </button>
    <p x-cloak x-show="error" x-text="error" class="mt-1 text-xs font-medium"></p>
</div>
