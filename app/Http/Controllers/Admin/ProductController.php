<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ImageUploadService;
use App\Services\ProductCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductCatalog $catalog,
        private readonly ImageUploadService $images,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');

        $query = Product::query()->with('category');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if (is_numeric($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        $products = $query->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product([
                'is_active' => true,
                'is_sold_out' => false,
                'sort_order' => 0,
            ]),
            'categories' => $this->activeCategories(),
            'action' => route('admin.products.store'),
            'method' => 'POST',
            'title' => 'Tambah produk',
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->store($request->file('image'), 'products');
        }

        Product::query()->create($data);
        $this->catalog->bump();

        return redirect()->route('admin.products.index')
            ->with('status', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => $this->activeCategories(),
            'action' => route('admin.products.update', $product),
            'method' => 'PATCH',
            'title' => 'Ubah produk',
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $oldPrice = (int) $product->price;
        $oldImage = $product->image_path;
        $data = $this->validatedData($request);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->store($request->file('image'), 'products');
        }

        $product->update($data);

        if (! empty($data['image_path']) && $oldImage && $data['image_path'] !== $oldImage) {
            $this->images->delete($oldImage);
        }

        if ($oldPrice !== (int) $product->price) {
            $this->audit->log(
                action: 'product_price_changed',
                user: $this->actor(),
                entityType: 'product',
                entityId: $product->id,
                meta: [
                    'old' => ['price' => $oldPrice],
                    'new' => ['price' => (int) $product->price],
                ],
                ip: $request->ip(),
            );
        }

        $this->catalog->bump();

        return redirect()->route('admin.products.index')
            ->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();
        $this->catalog->bump();

        return redirect()->route('admin.products.index')
            ->with('status', 'Produk dihapus dari daftar menu.');
    }

    public function toggleSoldOut(Product $product): JsonResponse
    {
        $product->forceFill([
            'is_sold_out' => ! $product->is_sold_out,
        ])->save();

        $this->catalog->bump();

        return response()->json([
            'id' => $product->id,
            'is_sold_out' => $product->is_sold_out,
        ]);
    }

    private function validatedData(ProductRequest $request): array
    {
        return [
            'name' => $request->string('name')->toString(),
            'code' => $request->input('code') ?: null,
            'price' => $request->integer('price'),
            'category_id' => $request->integer('category_id'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $request->integer('sort_order'),
        ];
    }

    private function activeCategories()
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
