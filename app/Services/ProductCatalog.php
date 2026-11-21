<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProductCatalog
{
    public const CACHE_PRODUCTS = 'catalog:products';

    public const CACHE_CATEGORIES = 'catalog:categories';

    /**
     * Katalog aktif yang dipakai Kasir. Di-cache per versi katalog.
     *
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        $version = (int) setting('catalog_version', 1);

        return Cache::remember($this->key(self::CACHE_PRODUCTS, $version), now()->addDay(), function () {
            return Product::query()
                ->select('products.*')
                ->join('categories', 'categories.id', '=', 'products.category_id')
                ->where('products.is_active', true)
                ->where('categories.is_active', true)
                ->orderBy('categories.sort_order')
                ->orderBy('products.sort_order')
                ->orderBy('products.name')
                ->with('category')
                ->get();
        });
    }

    /**
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        $version = (int) setting('catalog_version', 1);

        return Cache::remember($this->key(self::CACHE_CATEGORIES, $version), now()->addDay(), function () {
            return Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        });
    }

    /**
     * Payload ringan untuk halaman kasir dan endpoint polling menu.
     * Harga selalu diambil dari database, bukan dari browser.
     *
     * @return array{catalog_version: int, categories: array<int, array{id: int, name: string}>, products: array<int, array<string, mixed>>}
     */
    public function kasirPayload(): array
    {
        return [
            'catalog_version' => (int) setting('catalog_version', 1),
            'categories' => $this->categories()
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                ])
                ->values()
                ->all(),
            'products' => $this->products()
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->code,
                    'categoryId' => $product->category_id,
                    'price' => (int) $product->price,
                    'soldOut' => (bool) $product->is_sold_out,
                    'imageUrl' => $product->image_path ? asset('storage/'.$product->image_path) : null,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Naikkan versi katalog dan buang cache lama. Dipanggil setelah perubahan
     * kategori atau produk.
     */
    public function bump(): int
    {
        $oldVersion = (int) setting('catalog_version', 1);

        $version = DB::transaction(function () {
            $setting = Setting::query()
                ->where('key', 'catalog_version')
                ->lockForUpdate()
                ->first();

            $next = ((int) ($setting?->value ?? 0)) + 1;

            Setting::query()->updateOrCreate(
                ['key' => 'catalog_version'],
                ['value' => (string) $next],
            );

            return $next;
        });

        Cache::forget($this->key(self::CACHE_PRODUCTS, $oldVersion));
        Cache::forget($this->key(self::CACHE_CATEGORIES, $oldVersion));
        app(SettingService::class)->forget('catalog_version');

        return $version;
    }

    private function key(string $name, int $version): string
    {
        return "{$name}:v{$version}";
    }
}
