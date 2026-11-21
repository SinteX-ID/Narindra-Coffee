<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\ProductCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    Storage::fake('public');

    $this->admin = User::factory()->role(Role::Admin)->create();
    Setting::query()->updateOrCreate(['key' => 'catalog_version'], ['value' => '1']);
});

it('menolak semua role non-admin pada route admin', function () {
    $kasir = User::factory()->role(Role::Kasir)->create();

    foreach ([
        route('admin.index'),
        route('admin.categories.index'),
        route('admin.categories.create'),
        route('admin.products.index'),
        route('admin.products.create'),
        route('admin.users.index'),
        route('admin.users.create'),
        route('admin.settings.edit'),
    ] as $url) {
        $this->actingAs($kasir)->get($url)->assertForbidden();
    }

    $this->actingAs($kasir)->post(route('admin.categories.store'), [])->assertForbidden();
    $this->actingAs($kasir)->post(route('admin.products.store'), [])->assertForbidden();
    $this->actingAs($kasir)->post(route('admin.users.store'), [])->assertForbidden();
    $this->actingAs($kasir)->put(route('admin.settings.update'), [])->assertForbidden();
});

it('admin bisa mengelola kategori dan menaikkan versi katalog', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Minuman',
            'sort_order' => 2,
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.categories.index'));

    $this->assertDatabaseHas('categories', [
        'name' => 'Minuman',
        'sort_order' => 2,
        'is_active' => 1,
    ]);
    expect((int) Setting::where('key', 'catalog_version')->value('value'))->toBe(2);

    $category = Category::query()->firstWhere('name', 'Minuman');

    $this->actingAs($this->admin)
        ->patch(route('admin.categories.update', $category), [
            'name' => 'Minuman Dingin',
            'sort_order' => 1,
        ])
        ->assertRedirect(route('admin.categories.index'));

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Minuman Dingin',
        'sort_order' => 1,
        'is_active' => 0,
    ]);
    expect((int) Setting::where('key', 'catalog_version')->value('value'))->toBe(3);
});

it('validasi field produk menolak data invalid', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), [
            'name' => '',
            'price' => 'bukan-angka',
            'category_id' => 99999,
            'sort_order' => -1,
        ])
        ->assertSessionHasErrors(['name', 'price', 'category_id', 'sort_order']);
});

it('admin bisa menambah produk dengan gambar yang di-resize dan dikompres', function () {
    $category = Category::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), [
            'name' => 'Kopi Latte',
            'code' => 'KL-01',
            'price' => 25000,
            'category_id' => $category->id,
            'sort_order' => 1,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('latte-besar.png', 1200, 800),
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->firstWhere('name', 'Kopi Latte');

    expect($product)->not->toBeNull()
        ->and($product->price)->toBe(25000)
        ->and($product->image_path)->toStartWith('products/');

    Storage::disk('public')->assertExists($product->image_path);

    [$width, $height] = getimagesize(Storage::disk('public')->path($product->image_path));

    expect($width)->toBeLessThanOrEqual(800)
        ->and($height)->toBeLessThanOrEqual(800)
        ->and((int) Setting::where('key', 'catalog_version')->value('value'))->toBe(2);
});

it('menerima upload gambar WebP memakai GD', function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD WebP tidak tersedia di lingkungan ini.');
    }

    $category = Category::factory()->create();
    $temporary = tempnam(sys_get_temp_dir(), 'narindra-webp-');
    $image = imagecreatetruecolor(900, 600);
    imagewebp($image, $temporary, 90);
    imagedestroy($image);

    $file = new UploadedFile($temporary, 'menu.webp', 'image/webp', null, true);

    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), [
            'name' => 'Kopi WebP',
            'price' => 20000,
            'category_id' => $category->id,
            'sort_order' => 1,
            'image' => $file,
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->firstWhere('name', 'Kopi WebP');

    expect($product->image_path)->toEndWith('.webp');
    Storage::disk('public')->assertExists($product->image_path);

    @unlink($temporary);
});

it('menolak upload file bukan gambar pada produk', function () {
    $category = Category::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), [
            'name' => 'Produk Salah Gambar',
            'price' => 20000,
            'category_id' => $category->id,
            'sort_order' => 1,
            'image' => UploadedFile::fake()->create('menu.txt', 20, 'text/plain'),
        ])
        ->assertSessionHasErrors('image');
});

it('mencatat perubahan harga dengan nilai lama dan baru', function () {
    $product = Product::factory()->create(['price' => 20000]);

    $this->actingAs($this->admin)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'price' => 25000,
            'category_id' => $product->category_id,
            'sort_order' => $product->sort_order,
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.products.index'));

    $log = AuditLog::query()->firstWhere('action', 'product_price_changed');

    expect($log)->not->toBeNull()
        ->and($log->entity_type)->toBe('product')
        ->and($log->entity_id)->toBe($product->id)
        ->and($log->meta['old']['price'])->toBe(20000)
        ->and($log->meta['new']['price'])->toBe(25000);

    expect((int) Setting::where('key', 'catalog_version')->value('value'))->toBe(2);
});

it('bisa menandai habis tanpa memuat ulang dan menghapus produk secara soft delete', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->admin)
        ->patchJson(route('admin.products.sold-out', $product))
        ->assertOk()
        ->assertJson(['id' => $product->id, 'is_sold_out' => true]);

    expect($product->fresh()->is_sold_out)->toBeTrue();

    $this->actingAs($this->admin)
        ->delete(route('admin.products.destroy', $product))
        ->assertRedirect(route('admin.products.index'));

    $this->assertSoftDeleted('products', ['id' => $product->id]);
    expect((int) Setting::where('key', 'catalog_version')->value('value'))->toBe(3);
});

it('bisa mencari dan memfilter produk', function () {
    $kopi = Category::factory()->create(['name' => 'Kopi']);
    $teh = Category::factory()->create(['name' => 'Teh']);

    Product::factory()->for($kopi)->create(['name' => 'Kopi Susu']);
    Product::factory()->for($teh)->create(['name' => 'Teh Hangat']);

    $this->actingAs($this->admin)
        ->get(route('admin.products.index', ['q' => 'Kopi', 'category_id' => $kopi->id]))
        ->assertOk()
        ->assertSee('Kopi Susu')
        ->assertDontSee('Teh Hangat');
});

it('katalog cache terbarui setelah versi dinaikkan', function () {
    $catalog = app(ProductCatalog::class);
    $category = Category::factory()->create();
    $product = Product::factory()->for($category)->create(['price' => 15000]);

    expect($catalog->products())->toHaveCount(1)
        ->and($catalog->products()->first()->price)->toBe(15000);

    $versionBefore = (int) setting('catalog_version');

    $product->update(['price' => 18000]);
    $catalog->bump();

    expect((int) setting('catalog_version'))->toBe($versionBefore + 1)
        ->and(Cache::has(ProductCatalog::CACHE_PRODUCTS.':v'.$versionBefore))->toBeFalse()
        ->and($catalog->products()->first()->price)->toBe(18000);
});

it('admin bisa menambah dan mengubah pengguna serta mencatat audit', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Kasir Baru',
            'username' => 'kasirbaru',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'kasir',
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::query()->firstWhere('username', 'kasirbaru');

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(Role::Kasir);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user_created',
        'entity_type' => 'user',
        'entity_id' => $user->id,
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $user), [
            'name' => 'Barista Baru',
            'username' => 'kasirbaru',
            'role' => 'barista',
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.users.index'));

    $log = AuditLog::query()->firstWhere('action', 'user_updated');

    expect($log->meta['old']['role'])->toBe('kasir')
        ->and($log->meta['new']['role'])->toBe('barista')
        ->and($log->meta['new']['name'])->toBe('Barista Baru');
});

it('admin tidak bisa menonaktifkan atau menghapus akunnya sendiri', function () {
    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name,
            'username' => $this->admin->username,
            'role' => 'admin',
            'is_active' => 0,
        ])
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->delete(route('admin.users.destroy', $this->admin))
        ->assertForbidden();

    expect(User::query()->find($this->admin->id))->not->toBeNull();
});

it('pengguna yang sudah punya transaksi hanya bisa dinonaktifkan', function () {
    $cashier = User::factory()->role(Role::Kasir)->create();
    Order::factory()->create(['created_by' => $cashier->id]);

    $this->actingAs($this->admin)
        ->delete(route('admin.users.destroy', $cashier))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error');

    expect(User::query()->find($cashier->id))->not->toBeNull();

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $cashier), [
            'name' => $cashier->name,
            'username' => $cashier->username,
            'role' => 'kasir',
            'is_active' => 0,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($cashier->fresh()->is_active)->toBeFalse();
});

it('reset password pengguna dicatat tanpa menyimpan password asli', function () {
    $cashier = User::factory()->role(Role::Kasir)->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.users.password', $cashier), [
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ])
        ->assertRedirect(route('admin.users.index'));

    $log = AuditLog::query()->firstWhere('action', 'user_password_reset');

    expect($log->meta['old']['password'])->toBe('[redacted]')
        ->and($log->meta['new']['password'])->toBe('[redacted]')
        ->and($log->meta)->not->toContain('PasswordBaru123!');

    expect(Hash::check('PasswordBaru123!', $cashier->fresh()->password))->toBeTrue();
});

it('pengaturan toko tersimpan, langsung terbaca, dan diaudit', function () {
    Setting::query()->updateOrCreate(['key' => 'store_name'], ['value' => 'Toko Lama']);
    Cache::flush();

    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), [
            'store_name' => 'Kopi Narindra Baru',
            'store_address' => 'Jl. Mawar No. 1',
            'store_phone' => '081234567890',
            'receipt_footer' => 'Terima kasih!',
            'paper_width' => '80',
            'denominations' => '100000, 50000, 20000',
            'late_threshold_minutes' => 15,
            'poll_interval_seconds' => 5,
        ])
        ->assertRedirect(route('admin.settings.edit'));

    expect(setting('store_name'))->toBe('Kopi Narindra Baru')
        ->and(setting('paper_width'))->toBe('80')
        ->and(json_decode((string) setting('denominations'), true))->toBe([100000, 50000, 20000]);

    $this->actingAs($this->admin)
        ->get(route('admin.index'))
        ->assertOk()
        ->assertSee('Kopi Narindra Baru');

    $log = AuditLog::query()->firstWhere('action', 'setting_updated');

    expect($log->meta['changes']['store_name']['old'])->toBe('Toko Lama')
        ->and($log->meta['changes']['store_name']['new'])->toBe('Kopi Narindra Baru')
        ->and($log->meta['changes']['paper_width']['old'])->not->toBe('80');
});

it('logo toko bisa diunggah dan tampil di header', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), [
            'store_name' => 'Toko Dengan Logo',
            'store_address' => '',
            'store_phone' => '',
            'receipt_footer' => 'Terima kasih.',
            'paper_width' => '58',
            'denominations' => '100000, 50000',
            'late_threshold_minutes' => 10,
            'poll_interval_seconds' => 4,
            'logo' => UploadedFile::fake()->image('logo-baru.png', 400, 200),
        ])
        ->assertRedirect(route('admin.settings.edit'));

    $logoPath = setting('logo_path');

    expect($logoPath)->toStartWith('settings/');
    Storage::disk('public')->assertExists($logoPath);

    $this->actingAs($this->admin)
        ->get(route('admin.index'))
        ->assertOk()
        ->assertSee('storage/'.$logoPath, false);
});

it('validasi pengaturan menolak pecahan uang invalid', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), [
            'store_name' => 'Toko Salah',
            'paper_width' => '100',
            'denominations' => 'abc, 0',
            'late_threshold_minutes' => 10,
            'poll_interval_seconds' => 4,
        ])
        ->assertSessionHasErrors(['paper_width', 'denominations']);
});
