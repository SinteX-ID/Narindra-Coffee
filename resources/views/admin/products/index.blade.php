<x-layouts.app :title="__('admin.products')">
    <div class="space-y-5">
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold">{{ __('admin.products') }}</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">Kelola menu, harga, dan ketersediaan.</p>
                </div>
                <a href="{{ route('admin.products.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)]">
                    + {{ __('admin.add') }} {{ __('admin.products') }}
                </a>
            </div>

            <form method="GET" action="{{ route('admin.products.index') }}" class="mt-5 grid gap-3 sm:grid-cols-[1fr_180px_auto] sm:items-end">
                <x-input label="{{ __('admin.search') }}" name="q" :value="$search" placeholder="Nama atau kode produk" />
                <x-select
                    label="{{ __('admin.category') }}"
                    name="category_id"
                    :options="['' => 'Semua kategori'] + $categories->pluck('name', 'id')->toArray()"
                    :selected="$categoryId"
                />
                <x-button type="submit">{{ __('admin.search') }}</x-button>
            </form>
        </x-card>

        <div class="space-y-3 md:hidden">
            @forelse ($products as $product)
                <x-card>
                    <div class="flex gap-3">
                        @if ($product->image_path)
                            <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="h-16 w-16 shrink-0 rounded border border-[var(--color-border)] object-cover">
                        @else
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded border border-[var(--color-border)] text-xs text-[var(--color-muted)]">Tanpa gambar</div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ $product->name }}</p>
                            <p class="mt-0.5 text-sm">{{ rupiah($product->price) }}</p>
                            <p class="mt-0.5 text-xs text-[var(--color-muted)]">{{ $product->category?->name }} · {{ __('admin.order') }} {{ $product->sort_order }}</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @include('admin.products.partials.toggle', ['product' => $product])
                        <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-4 text-sm font-semibold">
                            {{ __('admin.edit') }}
                        </a>
                        <x-modal-confirm
                            :title="'Hapus '.$product->name.'?'"
                            trigger="{{ __('admin.delete') }}"
                            label="Ya, hapus"
                            :action="route('admin.products.destroy', $product)"
                            method="DELETE"
                        >
                            Produk akan disembunyikan dari menu. Riwayat order tetap tersimpan.
                        </x-modal-confirm>
                    </div>
                </x-card>
            @empty
                <x-empty-state :title="__('admin.empty')" />
            @endforelse
        </div>

        <x-card class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[var(--color-border)]">
                        <tr>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.name') }}</th>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.price') }}</th>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.category') }}</th>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.status') }}</th>
                            <th class="py-3 font-semibold">{{ __('admin.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr class="border-b border-[var(--color-border)] last:border-0">
                                <td class="py-3 pr-4">
                                    <div class="flex items-center gap-3">
                                        @if ($product->image_path)
                                            <img src="{{ asset('storage/'.$product->image_path) }}" alt="" class="h-10 w-10 rounded border border-[var(--color-border)] object-cover">
                                        @endif
                                        <div>
                                            <p class="font-semibold">{{ $product->name }}</p>
                                            <p class="text-xs text-[var(--color-muted)]">{{ $product->code ?: '—' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 pr-4">{{ rupiah($product->price) }}</td>
                                <td class="py-3 pr-4">{{ $product->category?->name }}</td>
                                <td class="py-3 pr-4">@include('admin.products.partials.toggle', ['product' => $product])</td>
                                <td class="py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-border)] px-4 font-semibold">
                                            {{ __('admin.edit') }}
                                        </a>
                                        <x-modal-confirm
                                            :title="'Hapus '.$product->name.'?'"
                                            trigger="{{ __('admin.delete') }}"
                                            label="Ya, hapus"
                                            :action="route('admin.products.destroy', $product)"
                                            method="DELETE"
                                        >
                                            Produk akan disembunyikan dari menu. Riwayat order tetap tersimpan.
                                        </x-modal-confirm>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-[var(--color-muted)]">{{ __('admin.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $products->links() }}
    </div>
</x-layouts.app>
