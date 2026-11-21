<?php

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\Role;
use App\Exceptions\StatusConflictException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\BaristaService;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

function openShiftForBaristaTest(): Shift
{
    $cashier = User::factory()->role(Role::Kasir)->create();

    return app(ShiftService::class)->open($cashier, 100000);
}

function makeBaristaOrder(
    Shift $shift,
    OrderStatus $status,
    string $orderNo,
    array $timestamps = [],
    ?string $cancelReason = null,
): Order {
    /** @var Order $order */
    $order = Order::factory()->create([
        'shift_id' => $shift->id,
        'business_date' => $shift->business_date->toDateString(),
        'order_no' => $orderNo,
        'order_type' => OrderType::DineIn,
        'table_label' => 'Meja '.substr($orderNo, -1),
        'status' => $status,
        'subtotal' => 20000,
        'total' => 20000,
        'created_by' => $shift->cashier_id,
        'paid_at' => now()->subMinutes(30),
        'queued_at' => $timestamps['queued_at'] ?? now()->subMinutes(30),
        'started_at' => $timestamps['started_at'] ?? null,
        'done_at' => $timestamps['done_at'] ?? null,
        'cancel_reason' => $cancelReason,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'name_snapshot' => 'Kopi Latte',
        'price_snapshot' => 20000,
        'quantity' => 1,
        'line_total' => 20000,
        'note' => 'Tanpa gula',
    ]);

    return $order;
}

beforeEach(function () {
    Cache::flush();

    foreach ([
        'poll_interval_seconds' => '4',
        'late_threshold_minutes' => '10',
        'store_name' => 'Kopi Test',
    ] as $key => $value) {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    $this->barista = User::factory()->role(Role::Barista)->create();
    $this->shift = openShiftForBaristaTest();
});

it('menampilkan dashboard dan endpoint hanya untuk role yang diizinkan', function () {
    $this->actingAs($this->barista)
        ->get(route('barista.index'))
        ->assertOk()
        ->assertSee('Daftar pesanan')
        ->assertSee('Aktifkan suara');

    $this->actingAs($this->barista)
        ->getJson(route('barista.orders'))
        ->assertOk();

    foreach ([Role::Owner, Role::Admin] as $role) {
        $viewer = User::factory()->role($role)->create();

        $this->actingAs($viewer)->get(route('barista.index'))->assertOk();
        $this->actingAs($viewer)->getJson(route('barista.orders'))->assertOk();
    }

    $kasir = User::factory()->role(Role::Kasir)->create();

    $this->actingAs($kasir)->get(route('barista.index'))->assertForbidden();
    $this->actingAs($kasir)->getJson(route('barista.orders'))->assertForbidden();

    $this->app['auth']->forgetUser();

    $this->get(route('barista.index'))->assertRedirect(route('login'));
});

it('hanya menampilkan order lunas pada hari bisnis berjalan', function () {
    makeBaristaOrder($this->shift, OrderStatus::MenungguBayar, '0001');
    $antre = makeBaristaOrder($this->shift, OrderStatus::Antre, '0002');
    makeBaristaOrder($this->shift, OrderStatus::Proses, '0003');
    makeBaristaOrder($this->shift, OrderStatus::Selesai, '0004');

    $otherShift = openShiftForBaristaTest();
    $otherShift->update([
        'business_date' => now()->subDay()->toDateString(),
        'opened_at' => now()->subDay(),
    ]);
    makeBaristaOrder($otherShift, OrderStatus::Antre, '0099');

    $response = $this->actingAs($this->barista)
        ->getJson(route('barista.orders'))
        ->assertOk();

    $orderNumbers = collect($response->json('orders'))->pluck('order_no')->all();

    expect($orderNumbers)->toContain('0002')
        ->and($orderNumbers)->toContain('0003')
        ->and($orderNumbers)->toContain('0004')
        ->and($orderNumbers)->not->toContain('0001')
        ->and($orderNumbers)->not->toContain('0099')
        ->and($response->json('counts.antre'))->toBe(1)
        ->and($response->json('counts.proses'))->toBe(1)
        ->and($response->json('counts.selesai'))->toBe(1)
        ->and($antre->fresh()->status)->toBe(OrderStatus::Antre);
});

it('memberikan struktur respons ringan dengan item yang sudah dimuat', function () {
    makeBaristaOrder($this->shift, OrderStatus::Antre, '0005');

    $this->actingAs($this->barista)
        ->getJson(route('barista.orders'))
        ->assertOk()
        ->assertJsonStructure([
            'orders' => [
                '*' => [
                    'id',
                    'order_no',
                    'status',
                    'status_label',
                    'order_type',
                    'order_type_label',
                    'table_label',
                    'customer_name',
                    'note',
                    'cancel_reason',
                    'queued_at',
                    'started_at',
                    'done_at',
                    'items' => [
                        '*' => ['qty', 'name', 'note'],
                    ],
                ],
            ],
            'counts' => ['antre', 'proses', 'selesai'],
            'server_now',
            'business_date',
            'late_threshold_minutes',
            'etag',
        ])
        ->assertJsonPath('orders.0.items.0.name', 'Kopi Latte')
        ->assertJsonPath('late_threshold_minutes', 10);
});

it('mengembalikan 304 bila tidak ada perubahan', function () {
    makeBaristaOrder($this->shift, OrderStatus::Antre, '0006');

    $first = $this->actingAs($this->barista)
        ->getJson(route('barista.orders'))
        ->assertOk();

    $etag = $first->headers->get('ETag');

    expect($etag)->not->toBeNull();

    $this->actingAs($this->barista)
        ->withHeader('If-None-Match', $etag)
        ->getJson(route('barista.orders'))
        ->assertStatus(304);

    $order = Order::query()->where('order_no', '0006')->firstOrFail();

    $this->actingAs($this->barista)
        ->postJson(route('barista.orders.start', $order))
        ->assertOk();

    $this->actingAs($this->barista)
        ->withHeader('If-None-Match', $etag)
        ->getJson(route('barista.orders'))
        ->assertOk();
});

it('memindahkan antre ke proses lalu selesai dan mengisi timestamp', function () {
    $order = makeBaristaOrder($this->shift, OrderStatus::Antre, '0007');

    $this->actingAs($this->barista)
        ->postJson(route('barista.orders.start', $order))
        ->assertOk()
        ->assertJsonPath('order.status', 'proses')
        ->assertJsonPath('order.status_label', 'Proses');

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Proses)
        ->and($order->started_at)->not->toBeNull()
        ->and($order->done_at)->toBeNull();

    $this->actingAs($this->barista)
        ->postJson(route('barista.orders.finish', $order))
        ->assertOk()
        ->assertJsonPath('order.status', 'selesai');

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Selesai)
        ->and($order->done_at)->not->toBeNull();
});

it('menolak transisi status yang tidak valid', function () {
    $proses = makeBaristaOrder($this->shift, OrderStatus::Proses, '0008');
    $antre = makeBaristaOrder($this->shift, OrderStatus::Antre, '0009');

    $this->actingAs($this->barista)
        ->postJson(route('barista.orders.start', $proses))
        ->assertStatus(409)
        ->assertJsonPath('order.status', 'proses');

    $this->actingAs($this->barista)
        ->postJson(route('barista.orders.finish', $antre))
        ->assertStatus(409)
        ->assertJsonPath('order.status', 'antre');

    expect($proses->fresh()->status)->toBe(OrderStatus::Proses)
        ->and($antre->fresh()->status)->toBe(OrderStatus::Antre);
});

it('mendeteksi konflik saat dua perangkat mengubah order yang sama', function () {
    $order = makeBaristaOrder($this->shift, OrderStatus::Antre, '0010');
    $staleCopy = $order->fresh();

    app(BaristaService::class)->start($order);

    expect(fn () => app(BaristaService::class)->start($staleCopy))
        ->toThrow(StatusConflictException::class);

    $this->actingAs($this->barista)
        ->postJson(route('barista.orders.start', $staleCopy))
        ->assertStatus(409)
        ->assertJsonPath('order.status', 'proses');
});

it('owner dan admin tidak bisa mengubah status order', function () {
    $order = makeBaristaOrder($this->shift, OrderStatus::Antre, '0011');

    foreach ([Role::Owner, Role::Admin] as $role) {
        $viewer = User::factory()->role($role)->create();

        $this->actingAs($viewer)
            ->postJson(route('barista.orders.start', $order))
            ->assertForbidden();
    }

    expect($order->fresh()->status)->toBe(OrderStatus::Antre);
});

it('menyiapkan kartu dibatalkan dengan alasan untuk dikonfirmasi barista', function () {
    makeBaristaOrder($this->shift, OrderStatus::Dibatalkan, '0012', [], 'Salah pesan pelanggan');

    $this->actingAs($this->barista)
        ->getJson(route('barista.orders'))
        ->assertOk()
        ->assertJsonPath('orders.0.status', 'dibatalkan')
        ->assertJsonPath('orders.0.cancel_reason', 'Salah pesan pelanggan');

    $this->actingAs($this->barista)
        ->get(route('barista.index'))
        ->assertOk()
        ->assertSee('Order dibatalkan')
        ->assertSee('Mengerti')
        ->assertSee('Terlambat')
        ->assertSee('Aktifkan suara');
});
