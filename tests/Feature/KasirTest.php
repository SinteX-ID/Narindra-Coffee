<?php

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\ProductCatalog;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function openKasirShift(User $kasir): Shift
{
    return app(ShiftService::class)->open($kasir, 100000);
}

function orderPayload(array $items, array $overrides = []): array
{
    return array_merge([
        'client_token' => Str::uuid()->toString(),
        'order_type' => 'dine_in',
        'table_label' => 'Meja 1',
        'customer_name' => '',
        'note' => '',
        'cart' => json_encode($items),
    ], $overrides);
}

beforeEach(function () {
    Cache::flush();
    Setting::query()->updateOrCreate(['key' => 'catalog_version'], ['value' => '1']);
    $this->kasir = User::factory()->role(Role::Kasir)->create();
});

it('hanya kasir yang bisa mengakses route kasir', function () {
    $admin = User::factory()->role(Role::Admin)->create();

    $this->actingAs($admin)->get(route('kasir.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('kasir.menu'))->assertForbidden();
    $this->actingAs($admin)->post(route('kasir.orders.store'), [])->assertForbidden();
});

it('menampilkan form buka shift dan menolak order tanpa shift', function () {
    $this->actingAs($this->kasir)
        ->get(route('kasir.index'))
        ->assertOk()
        ->assertSee('Buka Shift')
        ->assertDontSee('Lanjut ke Pembayaran');

    $product = Product::factory()->create();

    $this->actingAs($this->kasir)
        ->post(route('kasir.orders.store'), orderPayload([
            ['product_id' => $product->id, 'qty' => 1, 'note' => ''],
        ]))
        ->assertRedirect(route('kasir.index'))
        ->assertSessionHas('error');

    $this->actingAs($this->kasir)
        ->getJson(route('kasir.menu'))
        ->assertForbidden();
});

it('membuka shift dengan modal format ribuan dan hanya satu shift per kasir', function () {
    $this->actingAs($this->kasir)
        ->post(route('kasir.shift.store'), ['opening_cash' => '150.000'])
        ->assertRedirect(route('kasir.index'));

    $shift = Shift::query()->firstOrFail();

    expect($shift->cashier_id)->toBe($this->kasir->id)
        ->and($shift->opening_cash)->toBe(150000)
        ->and($shift->business_date->toDateString())->toBe(now()->toDateString())
        ->and($shift->status->value)->toBe('open');

    $this->actingAs($this->kasir)
        ->post(route('kasir.shift.store'), ['opening_cash' => '50.000'])
        ->assertRedirect(route('kasir.index'))
        ->assertSessionHas('error');

    expect(Shift::query()->count())->toBe(1);

    $this->actingAs($this->kasir)
        ->getJson(route('kasir.menu'))
        ->assertOk()
        ->assertJsonStructure(['catalog_version', 'categories', 'products']);
});

it('menolak modal awal bukan angka', function () {
    $this->actingAs($this->kasir)
        ->post(route('kasir.shift.store'), ['opening_cash' => 'abc'])
        ->assertSessionHasErrors('opening_cash');

    expect(Shift::query()->count())->toBe(0);
});

it('menghitung ulang harga dari database dan menyimpan snapshot item', function () {
    openKasirShift($this->kasir);
    $product = Product::factory()->create(['price' => 25000]);

    $this->actingAs($this->kasir)
        ->post(route('kasir.orders.store'), orderPayload([
            [
                'product_id' => $product->id,
                'qty' => 2,
                'note' => 'less sugar',
                'price' => 1,
                'total' => 2,
            ],
        ], ['note' => 'Pesanan test']))
        ->assertRedirect();

    $order = Order::query()->firstOrFail();
    $item = $order->items()->firstOrFail();

    expect($order->status)->toBe(OrderStatus::MenungguBayar)
        ->and($order->subtotal)->toBe(50000)
        ->and($order->total)->toBe(50000)
        ->and($order->note)->toBe('Pesanan test')
        ->and($item->name_snapshot)->toBe($product->name)
        ->and($item->price_snapshot)->toBe(25000)
        ->and($item->quantity)->toBe(2)
        ->and($item->line_total)->toBe(50000)
        ->and($item->note)->toBe('less sugar');
});

it('menerima payload keranjang dari browser yang memakai productId', function () {
    openKasirShift($this->kasir);
    $products = Product::factory()->count(3)->create(['price' => 10000]);

    $cart = $products->map(fn (Product $product, int $index): array => [
        'productId' => $product->id,
        'name' => $product->name,
        'priceAtAdd' => 10000,
        'currentPrice' => 10000,
        'qty' => $index + 1,
        'note' => '',
        'priceChanged' => false,
        'available' => true,
    ])->all();

    $response = $this->actingAs($this->kasir)
        ->post(route('kasir.orders.store'), orderPayload($cart));

    $order = Order::query()->firstOrFail();

    $response->assertRedirect(route('kasir.payment.show', $order))
        ->assertSessionHasNoErrors();

    expect($order->items()->count())->toBe(3)
        ->and($order->total)->toBe(60000);
});

it('memakai pesan validasi bahasa Indonesia', function () {
    expect(__('validation.required', ['attribute' => 'nomor meja']))->toBe('nomor meja wajib diisi.');

    openKasirShift($this->kasir);

    $this->actingAs($this->kasir)
        ->from(route('kasir.index'))
        ->post(route('kasir.orders.store'), orderPayload([['qty' => 1]]))
        ->assertRedirect(route('kasir.index'))
        ->assertSessionHasErrors([
            'cart_items.0.product_id' => 'Produk pada keranjang tidak valid.',
        ]);
});

it('menolak menu yang sedang habis atau tidak aktif', function () {
    openKasirShift($this->kasir);
    $soldOut = Product::factory()->create(['is_sold_out' => true]);

    $this->actingAs($this->kasir)
        ->post(route('kasir.orders.store'), orderPayload([
            ['product_id' => $soldOut->id, 'qty' => 1, 'note' => ''],
        ]))
        ->assertRedirect(route('kasir.index'))
        ->assertSessionHas('error');

    expect(Order::query()->count())->toBe(0);

    $inactive = Product::factory()->create(['is_active' => false]);

    $this->actingAs($this->kasir)
        ->post(route('kasir.orders.store'), orderPayload([
            ['product_id' => $inactive->id, 'qty' => 1, 'note' => ''],
        ]))
        ->assertRedirect(route('kasir.index'))
        ->assertSessionHas('error');

    expect(Order::query()->count())->toBe(0);
});

it('idempotent terhadap client_token yang dikirim ulang', function () {
    openKasirShift($this->kasir);
    $product = Product::factory()->create(['price' => 18000]);
    $payload = orderPayload([
        ['product_id' => $product->id, 'qty' => 1, 'note' => ''],
    ]);

    $first = $this->actingAs($this->kasir)->post(route('kasir.orders.store'), $payload);
    $second = $this->actingAs($this->kasir)->post(route('kasir.orders.store'), $payload);

    expect(Order::query()->count())->toBe(1)
        ->and(Order::query()->firstOrFail()->items()->count())->toBe(1)
        ->and($first->headers->get('Location'))->toBe($second->headers->get('Location'));
});

it('mewajibkan meja untuk dine-in', function () {
    openKasirShift($this->kasir);
    $product = Product::factory()->create();

    $this->actingAs($this->kasir)
        ->post(route('kasir.orders.store'), orderPayload([
            ['product_id' => $product->id, 'qty' => 1, 'note' => ''],
        ], ['table_label' => '']))
        ->assertSessionHasErrors('table_label');

    expect(Order::query()->count())->toBe(0);

    $this->actingAs($this->kasir)
        ->post(route('kasir.orders.store'), orderPayload([
            ['product_id' => $product->id, 'qty' => 1, 'note' => ''],
        ], [
            'order_type' => 'takeaway',
            'table_label' => '',
            'customer_name' => 'Bu Sari',
        ]))
        ->assertRedirect();

    expect(Order::query()->firstOrFail()->customer_name)->toBe('Bu Sari');
});

it('kasir bisa melihat dan membatalkan order menunggu bayar miliknya', function () {
    $shift = openKasirShift($this->kasir);
    $order = Order::factory()->create([
        'shift_id' => $shift->id,
        'created_by' => $this->kasir->id,
        'status' => OrderStatus::MenungguBayar,
        'total' => 20000,
    ]);

    $this->actingAs($this->kasir)
        ->get(route('kasir.index'))
        ->assertOk()
        ->assertSee('Menunggu bayar')
        ->assertSee('Rp 20.000');

    $this->actingAs($this->kasir)
        ->patch(route('kasir.orders.cancel', $order))
        ->assertRedirect(route('kasir.index'));

    expect($order->fresh()->status)->toBe(OrderStatus::Dibatalkan)
        ->and($order->fresh()->cancelled_by)->toBe($this->kasir->id);

    $log = AuditLog::query()->firstWhere('action', 'order_cancelled');

    expect($log->meta['old']['status'])->toBe('menunggu_bayar')
        ->and($log->meta['new']['status'])->toBe('dibatalkan');
});

it('kasir tidak bisa membatalkan order yang sudah lunas atau milik kasir lain', function () {
    $shift = openKasirShift($this->kasir);
    $otherKasir = User::factory()->role(Role::Kasir)->create();

    $paid = Order::factory()->create([
        'shift_id' => $shift->id,
        'created_by' => $this->kasir->id,
        'status' => OrderStatus::Antre,
    ]);

    $this->actingAs($this->kasir)
        ->patch(route('kasir.orders.cancel', $paid))
        ->assertRedirect(route('kasir.index'))
        ->assertSessionHas('error');

    $foreign = Order::factory()->create([
        'created_by' => $otherKasir->id,
        'status' => OrderStatus::MenungguBayar,
    ]);

    $this->actingAs($this->kasir)
        ->patch(route('kasir.orders.cancel', $foreign))
        ->assertForbidden();

    expect($paid->fresh()->status)->toBe(OrderStatus::Antre)
        ->and($foreign->fresh()->status)->toBe(OrderStatus::MenungguBayar);
});

it('halaman pembayaran placeholder hanya bisa dibuka oleh kasir pemilik order', function () {
    $shift = openKasirShift($this->kasir);
    $order = Order::factory()->create([
        'shift_id' => $shift->id,
        'created_by' => $this->kasir->id,
        'status' => OrderStatus::MenungguBayar,
    ]);
    OrderItem::factory()->create(['order_id' => $order->id]);

    $this->actingAs($this->kasir)
        ->get(route('kasir.payment.show', $order))
        ->assertOk()
        ->assertSee('Ringkasan order')
        ->assertSee('Metode pembayaran');

    $otherKasir = User::factory()->role(Role::Kasir)->create();

    openKasirShift($otherKasir);

    $this->actingAs($otherKasir)
        ->get(route('kasir.payment.show', $order))
        ->assertForbidden();
});

it('endpoint menu mengikuti perubahan katalog admin', function () {
    openKasirShift($this->kasir);
    $product = Product::factory()->create(['price' => 15000]);

    $before = $this->actingAs($this->kasir)
        ->getJson(route('kasir.menu'))
        ->assertOk()
        ->json();

    expect($before['catalog_version'])->toBe(1)
        ->and($before['products'][0]['price'])->toBe(15000);

    $product->update(['price' => 17000]);
    app(ProductCatalog::class)->bump();

    $after = $this->actingAs($this->kasir)
        ->getJson(route('kasir.menu'))
        ->assertOk()
        ->json();

    expect($after['catalog_version'])->toBe(2)
        ->and($after['products'][0]['price'])->toBe(17000)
        ->and($after['products'][0]['name'])->toBe($product->name);
});

it('cache katalog menyimpan array dan pulih dari nilai lama yang rusak', function () {
    openKasirShift($this->kasir);
    $category = Category::factory()->create();
    Product::factory()->for($category)->create(['price' => 15000]);

    // Simulasi cache lama berisi objek Eloquent yang tidak bisa di-unserialize.
    Cache::put(ProductCatalog::CACHE_PRODUCTS.':v1', 'model-lama', now()->addDay());
    Cache::put(ProductCatalog::CACHE_CATEGORIES.':v1', 'model-lama', now()->addDay());

    $first = $this->actingAs($this->kasir)
        ->getJson(route('kasir.menu'))
        ->assertOk()
        ->json();
    $second = $this->actingAs($this->kasir)
        ->getJson(route('kasir.menu'))
        ->assertOk()
        ->json();

    expect($first)->toBe($second)
        ->and(Cache::get(ProductCatalog::CACHE_PRODUCTS.':v1'))->toBeArray()
        ->and(Cache::get(ProductCatalog::CACHE_CATEGORIES.':v1'))->toBeArray()
        ->and($first['products'][0]['price'])->toBe(15000);
});

it('katalog kasir menyembunyikan kategori dan produk nonaktif', function () {
    openKasirShift($this->kasir);
    $active = Category::factory()->create(['is_active' => true]);
    $inactive = Category::factory()->create(['is_active' => false]);

    Product::factory()->for($active)->create(['name' => 'Menu Aktif']);
    Product::factory()->for($inactive)->create(['name' => 'Menu Nonaktif']);

    $payload = $this->actingAs($this->kasir)
        ->getJson(route('kasir.menu'))
        ->json();

    expect(collect($payload['products'])->pluck('name')->all())->toContain('Menu Aktif')
        ->and(collect($payload['products'])->pluck('name')->all())->not->toContain('Menu Nonaktif');
});
