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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function hardeningOrder(Shift $shift, User $cashier, OrderStatus $status, ?PaymentMethod $method): Order
{
    $total = 25000;

    /** @var Order $order */
    $order = Order::query()->create([
        'shift_id' => $shift->id,
        'business_date' => $shift->business_date,
        'order_no' => 'H'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
        'client_token' => Str::uuid()->toString(),
        'status' => $status,
        'subtotal' => $total,
        'total' => $total,
        'created_by' => $cashier->id,
        'order_type' => 'dine_in',
        'table_label' => 'Meja 1',
        'paid_at' => $status === OrderStatus::MenungguBayar ? null : Carbon::parse('2026-11-22 10:00:00'),
        'queued_at' => $status === OrderStatus::MenungguBayar ? null : Carbon::parse('2026-11-22 10:01:00'),
    ]);

    if ($method !== null) {
        Payment::query()->create([
            'order_id' => $order->id,
            'method' => $method,
            'amount_due' => $total,
            'amount_tendered' => $total,
            'change_amount' => 0,
            'received_by' => $cashier->id,
            'paid_at' => Carbon::parse('2026-11-22 10:00:00'),
        ]);
    }

    return $order;
}

beforeEach(function () {
    Cache::flush();
    Storage::fake('backups');
    Carbon::setTestNow('2026-11-22 10:30:00');

    Setting::query()->updateOrCreate(['key' => 'store_name'], ['value' => 'Kedai Uji']);
    Setting::query()->updateOrCreate(['key' => 'catalog_version'], ['value' => '1']);
    Setting::query()->updateOrCreate(['key' => 'poll_interval_seconds'], ['value' => '4']);

    $this->actors = [
        'kasir' => User::factory()->role(Role::Kasir)->create(),
        'barista' => User::factory()->role(Role::Barista)->create(),
        'owner' => User::factory()->role(Role::Owner)->create(),
        'admin' => User::factory()->role(Role::Admin)->create(),
    ];

    $this->shift = Shift::query()->create([
        'cashier_id' => $this->actors['kasir']->id,
        'business_date' => '2026-11-22',
        'opened_at' => Carbon::parse('2026-11-22 07:00:00'),
        'status' => ShiftStatus::Open,
        'opening_cash' => 100000,
    ]);

    $category = Category::query()->create([
        'name' => 'Kopi',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->product = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Kopi Susu',
        'price' => 25000,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->category = $category;
    $this->targetUser = User::factory()->role(Role::Kasir)->create();
    $this->pendingOrder = hardeningOrder($this->shift, $this->actors['kasir'], OrderStatus::MenungguBayar, null);
    $this->paidOrder = hardeningOrder($this->shift, $this->actors['kasir'], OrderStatus::Selesai, PaymentMethod::Tunai);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('mencoba setiap route dengan empat role dan tanpa login', function () {
    $all = ['kasir', 'barista', 'owner', 'admin'];
    $missing = 999999;

    $matrix = [
        ['GET', 'home', $all, [], []],
        ['POST', 'logout', $all, [], []],
        ['GET', 'components.demo', $all, [], []],

        ['GET', 'kasir.index', ['kasir'], [], []],
        ['POST', 'kasir.shift.store', ['kasir'], [], []],
        ['GET', 'kasir.menu', ['kasir'], [], []],
        ['POST', 'kasir.orders.store', ['kasir'], [], []],
        ['PATCH', 'kasir.orders.cancel', ['kasir'], [$this->paidOrder], []],
        ['GET', 'kasir.payment.show', ['kasir'], [$this->pendingOrder], []],
        ['POST', 'kasir.payment.store', ['kasir'], [$this->paidOrder], []],
        ['GET', 'kasir.struk.show', ['kasir'], [$this->paidOrder], []],
        ['GET', 'kasir.closing.index', ['kasir'], [], []],
        ['POST', 'kasir.closing.store', ['kasir'], [$this->shift], []],
        ['GET', 'kasir.closing.summary', ['kasir'], [$this->shift], []],

        ['GET', 'kasir.riwayat.index', ['kasir', 'owner', 'admin'], [], []],
        ['GET', 'kasir.riwayat.show', ['kasir', 'owner', 'admin'], [$this->paidOrder], []],
        ['GET', 'kasir.riwayat.reprint', ['kasir', 'owner', 'admin'], [$this->paidOrder], []],
        ['POST', 'kasir.riwayat.cancel', ['owner', 'admin'], [$this->paidOrder], []],
        ['GET', 'audit.index', ['owner', 'admin'], [], []],

        ['GET', 'barista.index', ['barista', 'owner', 'admin'], [], []],
        ['GET', 'barista.orders', ['barista', 'owner', 'admin'], [], []],
        ['POST', 'barista.orders.start', ['barista'], [$this->paidOrder], []],
        ['POST', 'barista.orders.finish', ['barista'], [$this->paidOrder], []],

        ['GET', 'owner.index', ['owner'], [], []],
        ['GET', 'owner.rekap.export', ['owner'], [], []],
        ['GET', 'owner.orders.show', ['owner'], [$this->paidOrder], []],

        ['GET', 'admin.index', ['admin'], [], []],
        ['GET', 'admin.categories.index', ['admin'], [], []],
        ['POST', 'admin.categories.store', ['admin'], [], []],
        ['GET', 'admin.categories.create', ['admin'], [], []],
        ['PUT', 'admin.categories.update', ['admin'], [$missing], []],
        ['GET', 'admin.categories.edit', ['admin'], [$this->category], []],

        ['GET', 'admin.products.index', ['admin'], [], []],
        ['POST', 'admin.products.store', ['admin'], [], []],
        ['GET', 'admin.products.create', ['admin'], [], []],
        ['PUT', 'admin.products.update', ['admin'], [$missing], []],
        ['DELETE', 'admin.products.destroy', ['admin'], [$missing], []],
        ['GET', 'admin.products.edit', ['admin'], [$this->product], []],
        ['PATCH', 'admin.products.sold-out', ['admin'], [$missing], []],

        ['GET', 'admin.settings.edit', ['admin'], [], []],
        ['PUT', 'admin.settings.update', ['admin'], [], []],

        ['GET', 'admin.backups.index', ['admin'], [], []],
        ['POST', 'admin.backups.store', ['admin'], [], []],
        ['GET', 'admin.backups.download', ['admin'], ['backup-2026-11-22_100000-abc123.sql.gz'], []],
        ['GET', 'admin.system.index', ['admin'], [], []],

        ['GET', 'admin.users.index', ['admin'], [], []],
        ['POST', 'admin.users.store', ['admin'], [], []],
        ['GET', 'admin.users.create', ['admin'], [], []],
        ['PUT', 'admin.users.update', ['admin'], [$missing], []],
        ['DELETE', 'admin.users.destroy', ['admin'], [$missing], []],
        ['GET', 'admin.users.edit', ['admin'], [$this->targetUser], []],
        ['PATCH', 'admin.users.password', ['admin'], [$missing], []],
    ];

    foreach ($matrix as [$method, $routeName, $allowedRoles, $parameters, $payload]) {
        foreach ([null, ...$all] as $role) {
            $this->app['auth']->forgetUser();

            if ($role !== null) {
                $this->actingAs($this->actors[$role]);
            }

            $context = sprintf('%s %s sebagai %s', $method, $routeName, $role ?? 'tamu');
            $response = $this->call(
                $method,
                route($routeName, $parameters),
                $payload,
                [],
                [],
                ['HTTP_ACCEPT' => 'text/html'],
            );
            $status = $response->status();

            if ($role === null) {
                if ($status !== 302 || $response->headers->get('Location') !== route('login')) {
                    $this->fail("{$context}: harus dialihkan ke login, mendapat {$status}");
                }

                continue;
            }

            if (in_array($role, $allowedRoles, true)) {
                if (! in_array($status, [200, 302, 404, 409], true)) {
                    $this->fail("{$context}: status tidak terduga {$status}");
                }

                continue;
            }

            if ($status !== 403) {
                $this->fail("{$context}: harus 403, mendapat {$status}");
            }
        }
    }

    expect(count($matrix) * 5)->toBeGreaterThan(200);
});

it('membuka route publik untuk tamu dan menolak halaman login bagi user yang sudah masuk', function () {
    $this->get('/login')->assertOk();
    $this->get('/up')->assertOk();

    $this->post('/login', [
        'username' => 'tidak-ada',
        'password' => 'salahsalah',
    ])->assertSessionHasErrors('username');

    foreach ($this->actors as $actor) {
        $this->app['auth']->forgetUser();
        $this->actingAs($actor)->get('/login')->assertRedirect(route('home'));
    }
});
