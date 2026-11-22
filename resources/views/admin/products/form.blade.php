<x-layouts.app :title="$title">
    <x-card>
        <h1 class="text-2xl font-bold">{{ $title }}</h1>

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="mt-6 grid gap-4 md:grid-cols-2">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            <x-input label="{{ __('admin.name') }}" name="name" :value="$product->name" required />
            <x-input label="{{ __('admin.code') }}" name="code" :value="$product->code" placeholder="Opsional" />
            <x-input label="{{ __('admin.price') }}" name="price" type="number" :value="$product->price" min="0" required />
            <x-select
                label="{{ __('admin.category') }}"
                name="category_id"
                :options="$categories->pluck('name', 'id')->toArray()"
                :selected="$product->category_id"
                required
            />
            <x-input label="{{ __('admin.order') }}" name="sort_order" type="number" :value="$product->sort_order" min="0" required />
            <div>
                <x-input label="{{ __('admin.image') }} (JPG/PNG/WebP, maks. 2 MB)" name="image" type="file" accept="image/jpeg,image/png,image/webp" />
                @if ($product->image_path)
                    <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="mt-2 h-20 w-20 rounded border border-[var(--color-border)] object-cover">
                @endif
            </div>

            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_active" value="1" class="h-5 w-5" @checked(old('is_active', $product->is_active))>
                {{ __('admin.active') }}
            </label>

            <div class="flex flex-col gap-2 md:col-span-2 sm:flex-row">
                <x-button type="submit" x-bind:disabled="!online" data-critical>{{ __('admin.save') }}</x-button>
                <a href="{{ route('admin.products.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-5 text-sm font-semibold">
                    {{ __('admin.cancel') }}
                </a>
            </div>
        </form>
    </x-card>
</x-layouts.app>
