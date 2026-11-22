<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    Storage::fake('public');
    Carbon::setTestNow('2026-11-22 10:30:00');

    foreach ([
        'store_name' => 'Kedai Contoh',
        'receipt_footer' => 'Terima kasih.',
        'paper_width' => '58',
        'auto_print_receipt' => '0',
        'catalog_version' => '1',
        'poll_interval_seconds' => '4',
    ] as $key => $value) {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    $this->admin = User::factory()->role(Role::Admin)->create();
    $this->kasir = User::factory()->role(Role::Kasir)->create();
    $this->barista = User::factory()->role(Role::Barista)->create();

    $this->category = Category::query()->create([
        'name' => 'Kopi',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->product = Product::query()->create([
        'category_id' => $this->category->id,
        'name' => 'Kopi Susu',
        'price' => 25000,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->shift = Shift::query()->create([
        'cashier_id' => $this->kasir->id,
        'business_date' => '2026-11-22',
        'opened_at' => Carbon::parse('2026-11-22 07:00:00'),
        'status' => ShiftStatus::Open,
        'opening_cash' => 100000,
    ]);

    $this->pendingOrder = Order::query()->create([
        'shift_id' => $this->shift->id,
        'business_date' => '2026-11-22',
        'order_no' => 'P00001',
        'client_token' => Str::uuid()->toString(),
        'status' => OrderStatus::MenungguBayar,
        'subtotal' => 25000,
        'total' => 25000,
        'created_by' => $this->kasir->id,
        'order_type' => 'dine_in',
        'table_label' => 'Meja 1',
    ]);

    $this->paidOrder = Order::query()->create([
        'shift_id' => $this->shift->id,
        'business_date' => '2026-11-22',
        'order_no' => 'P00002',
        'client_token' => Str::uuid()->toString(),
        'status' => OrderStatus::Selesai,
        'subtotal' => 25000,
        'total' => 25000,
        'created_by' => $this->kasir->id,
        'order_type' => 'dine_in',
        'table_label' => 'Meja 2',
        'paid_at' => Carbon::parse('2026-11-22 10:00:00'),
        'queued_at' => Carbon::parse('2026-11-22 10:01:00'),
    ]);

    Payment::query()->create([
        'order_id' => $this->paidOrder->id,
        'method' => PaymentMethod::Tunai,
        'amount_due' => 25000,
        'amount_tendered' => 30000,
        'change_amount' => 5000,
        'received_by' => $this->kasir->id,
        'paid_at' => Carbon::parse('2026-11-22 10:00:00'),
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('memakai konfigurasi sesi yang aman dan wajar', function () {
    $config = file_get_contents(config_path('session.php'));
    $example = file_get_contents(base_path('.env.example'));

    expect(config('session.lifetime'))->toBe(30)
        ->and(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax')
        ->and($config)->toContain("env('SESSION_SECURE_COOKIE', true)")
        ->and($example)->toContain('SESSION_LIFETIME=30')
        ->and($example)->toContain('SESSION_SECURE_COOKIE=false');
});

it('menambahkan header keamanan pada respons web dan HSTS hanya di produksi', function () {
    $this->get('/login')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeaderMissing('Strict-Transport-Security');

    config()->set('app.env', 'production');

    $this->get('/login')
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

    config()->set('app.env', 'testing');
});

it('menolak request POST tanpa token CSRF', function () {
    $this->app->instance('env', 'production');

    $session = $this->app['session.store'];
    $session->start();
    $session->put('_token', 'token-asli');

    $request = Request::create('/login', 'POST', ['_token' => 'token-salah']);
    $request->setLaravelSession($session);

    $middleware = new PreventRequestForgery($this->app, $this->app['encrypter']);

    try {
        $middleware->handle($request, fn () => new Response('ok'));
        $this->fail('Request tanpa token CSRF seharusnya ditolak.');
    } catch (TokenMismatchException $exception) {
        expect($exception)->toBeInstanceOf(TokenMismatchException::class);
    } finally {
        $this->app->instance('env', 'testing');
    }
});

it('menyertakan token CSRF pada formulir utama', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('name="_token"', false);

    $this->actingAs($this->kasir)
        ->get(route('kasir.index'))
        ->assertOk()
        ->assertSee('name="_token"', false);

    $this->actingAs($this->admin)
        ->get(route('admin.products.create'))
        ->assertOk()
        ->assertSee('name="_token"', false);
});

it('meng-escape output yang berisi skrip', function () {
    $this->product->update(['name' => "<script>alert('xss')</script>"]);

    $this->actingAs($this->admin)
        ->get(route('admin.products.index', ['q' => 'script']))
        ->assertOk()
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('&lt;script&gt;', false);

    Setting::query()->updateOrCreate(['key' => 'store_name'], ['value' => '<script>alert(1)</script>']);
    Cache::flush();

    $this->app['auth']->forgetUser();

    $this->get('/login')
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

it('mengabaikan field mass assignment yang tidak diizinkan', function () {
    $this->actingAs($this->admin)->post(route('admin.products.store'), [
        'name' => 'Produk Aman',
        'category_id' => $this->category->id,
        'price' => 12000,
        'sort_order' => 1,
        'id' => 999999,
        'created_at' => '2000-01-01 00:00:00',
        'is_sold_out' => 1,
        'image_path' => 'jahat.png',
    ])->assertRedirect();

    $product = Product::query()->where('name', 'Produk Aman')->firstOrFail();

    expect($product->id)->not->toBe(999999)
        ->and($product->is_sold_out)->toBeFalse()
        ->and($product->image_path)->toBeNull()
        ->and($product->created_at->year)->not->toBe(2000);

    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Pengguna Aman',
        'username' => 'aman1',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => Role::Kasir->value,
        'id' => 999999,
        'created_at' => '2000-01-01 00:00:00',
    ])->assertRedirect();

    $user = User::query()->where('username', 'aman1')->firstOrFail();

    expect($user->id)->not->toBe(999999)
        ->and($user->created_at->year)->not->toBe(2000);
});

it('memvalidasi ekstensi dan mime upload serta memberi nama file acak', function () {
    $productPayload = [
        'name' => 'Produk Upload',
        'category_id' => $this->category->id,
        'price' => 12000,
        'sort_order' => 1,
        'image' => UploadedFile::fake()->image('shell.php', 20, 20),
    ];

    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), $productPayload)
        ->assertSessionHasErrors('image');

    $images = app(ImageUploadService::class);

    try {
        $images->store(UploadedFile::fake()->image('shell.php', 20, 20), 'products');
        $this->fail('Ekstensi .php seharusnya ditolak.');
    } catch (InvalidArgumentException $exception) {
        expect($exception->getMessage())->toContain('Ekstensi');
    }

    try {
        $images->store(UploadedFile::fake()->create('palsu.png', 8, 'image/png'), 'products');
        $this->fail('File bukan gambar dengan ekstensi .png seharusnya ditolak.');
    } catch (InvalidArgumentException $exception) {
        expect($exception->getMessage())->toContain('Isi file');
    }

    $first = $images->store(UploadedFile::fake()->image('latte.png', 40, 40), 'products');
    $second = $images->store(UploadedFile::fake()->image('latte.png', 40, 40), 'products');

    expect($first)->not->toBe($second)
        ->and(str_ends_with($first, '.png'))->toBeTrue()
        ->and(str_contains($first, 'latte'))->toBeFalse()
        ->and(Storage::disk('public')->exists($first))->toBeTrue()
        ->and(Storage::disk('public')->exists($second))->toBeTrue();
});

it('membatasi percobaan login dan meminta password minimal delapan karakter', function () {
    $this->post('/login', [
        'username' => 'ogaster',
        'password' => 'salah',
    ])->assertSessionHasErrors('password');

    $last = null;

    for ($i = 0; $i < 6; $i++) {
        $last = $this->post('/login', [
            'username' => 'pemakai-baru',
            'password' => 'password-salah',
        ]);
    }

    $last->assertSessionHasErrors('username');
    $messages = $this->app['session.store']->get('errors')->get('username');

    expect($messages[0])->toContain('Terlalu banyak percobaan')
        ->and($last->status())->toBe(302);
});

it('menyajikan manifest PWA white-label dengan ETag dan ikon lokal', function () {
    $response = $this->get('/manifest.webmanifest')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json');

    expect($response->json('name'))->toBe('Kedai Contoh')
        ->and($response->json('short_name'))->toBe('Kedai Contoh')
        ->and($response->json('display'))->toBe('standalone')
        ->and($response->json('theme_color'))->toBe('#111111')
        ->and($response->json('icons.0.sizes'))->toBe('192x192')
        ->and(file_exists(public_path('icons/icon-192.png')))->toBeTrue()
        ->and(file_exists(public_path('icons/icon-512.png')))->toBeTrue();

    $etag = $response->headers->get('ETag');

    $this->get('/manifest.webmanifest', ['If-None-Match' => $etag])
        ->assertStatus(Response::HTTP_NOT_MODIFIED);
});

it('menampilkan halaman error yang aman tanpa detail teknis', function () {
    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')
        ->assertDontSee('Stack trace');

    $this->actingAs($this->kasir)
        ->get('/admin')
        ->assertForbidden()
        ->assertSee('Akses ditolak');

    Route::get('/__phase10_419', fn () => throw new TokenMismatchException)->middleware('web');

    $this->get('/__phase10_419')
        ->assertStatus(419)
        ->assertSee('Sesi berakhir');

    config()->set('app.debug', false);
    Route::get('/__phase10_500', fn () => throw new RuntimeException('rahasia-stack'))->middleware('web');

    $this->get('/__phase10_500')
        ->assertStatus(500)
        ->assertSee('Terjadi kendala')
        ->assertDontSee('rahasia-stack')
        ->assertDontSee('Stack trace');

    config()->set('app.debug', true);
});

it('menyediakan state kosong, skeleton, error, offline, dan aksesibilitas dasar', function () {
    $kasirPage = $this->actingAs($this->kasir)
        ->get(route('kasir.index'))
        ->assertOk();

    $kasirPage
        ->assertSee('Lewati ke konten')
        ->assertSee('id="main-content"', false)
        ->assertSee('Tidak terhubung', false)
        ->assertSee('data-critical', false)
        ->assertSee('Memuat menu');

    $this->actingAs($this->kasir)
        ->get(route('kasir.payment.show', $this->pendingOrder))
        ->assertOk()
        ->assertSee('id="amount_tendered_display"', false)
        ->assertSee(':disabled="!online', false);

    $this->actingAs($this->barista)
        ->get(route('barista.index'))
        ->assertOk()
        ->assertSee('Memuat daftar pesanan')
        ->assertSee('role="tabpanel"', false)
        ->assertSee('aria-controls="order-panels"', false);

    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('overflow-x: hidden')
        ->and($css)->toContain(':focus-visible')
        ->and($css)->toContain('max-width: 100%');
});

it('menjaga draft keranjang sampai pembayaran berhasil', function () {
    $this->actingAs($this->kasir)
        ->get(route('kasir.payment.show', $this->pendingOrder))
        ->assertOk()
        ->assertDontSee('localStorage.removeItem', false);

    $this->actingAs($this->kasir)
        ->get(route('kasir.struk.show', $this->paidOrder))
        ->assertOk()
        ->assertSee('localStorage.removeItem', false)
        ->assertSee('kasir-cart:'.$this->kasir->id, false);
});

it('tidak mengekspos storage privat dan menjaga ukuran serta jumlah query halaman', function () {
    expect(Route::has('storage.local'))->toBeFalse();

    $this->get('/storage/private/rahasia.txt')->assertNotFound();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($this->kasir)
        ->get(route('kasir.index'))
        ->assertOk();

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCount)->toBeLessThan(60)
        ->and(strlen((string) $response->getContent()))->toBeLessThan(250000);
});
