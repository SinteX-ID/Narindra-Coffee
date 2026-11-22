<?php

use App\Enums\AuditAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ClosingService;
use App\Services\ReportService;
use App\Services\RiwayatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function riwayatShift(User $cashier, string $date, ShiftStatus $status = ShiftStatus::Open): Shift
{
    return Shift::factory()->create([
        'cashier_id' => $cashier->id,
        'business_date' => $date,
        'opened_at' => Carbon::parse($date.' 07:00:00'),
        'closed_at' => $status === ShiftStatus::Closed ? Carbon::parse($date.' 15:00:00') : null,
        'status' => $status,
    ]);
}

function riwayatOrder(
    Shift $shift,
    User $cashier,
    string $date,
    OrderStatus $status,
    ?PaymentMethod $method,
    int $total,
    Product $product,
    array $attributes = [],
): Order {
    static $sequence = 0;
    $sequence++;

    /** @var Order $order */
    $order = Order::factory()->create(array_merge([
        'shift_id' => $shift->id,
        'business_date' => $date,
        'order_no' => 'R'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT),
        'client_token' => Str::uuid()->toString(),
        'status' => $status,
        'subtotal' => $total,
        'total' => $total,
        'created_by' => $cashier->id,
        'table_label' => 'Meja '.($sequence % 5 + 1),
        'note' => 'Catatan order '.$sequence,
        'paid_at' => $status === OrderStatus::MenungguBayar ? null : Carbon::parse($date.' 10:00:00'),
        'queued_at' => $status === OrderStatus::MenungguBayar ? null : Carbon::parse($date.' 10:01:00'),
        'started_at' => in_array($status, [OrderStatus::Proses, OrderStatus::Selesai], true)
            ? Carbon::parse($date.' 10:05:00')
            : null,
        'done_at' => $status === OrderStatus::Selesai ? Carbon::parse($date.' 10:10:00') : null,
    ], $attributes));

    if ($method !== null) {
        Payment::query()->create([
            'order_id' => $order->id,
            'method' => $method,
            'amount_due' => $total,
            'amount_tendered' => $total,
            'change_amount' => 0,
            'received_by' => $cashier->id,
            'paid_at' => Carbon::parse($date.' 10:00:00'),
        ]);
    }

    $order->items()->create([
        'product_id' => $product->id,
        'name_snapshot' => $product->name,
        'price_snapshot' => $total,
        'quantity' => 1,
        'line_total' => $total,
    ]);

    return $order;
}

beforeEach(function () {
    Cache::flush();
    Carbon::setTestNow('2026-11-22 10:30:00');

    foreach ([
        'store_name' => 'Kopi Test',
        'receipt_footer' => 'Terima kasih.',
        'paper_width' => '58',
        'auto_print_receipt' => '0',
    ] as $key => $value) {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    $this->kasir = User::factory()->role(Role::Kasir)->create();
    $this->kasirLain = User::factory()->role(Role::Kasir)->create();
    $this->owner = User::factory()->role(Role::Owner)->create();
    $this->admin = User::factory()->role(Role::Admin)->create();
    $this->barista = User::factory()->role(Role::Barista)->create();

    $this->category = Category::factory()->create(['name' => 'Kopi', 'is_active' => true]);
    $this->product = Product::factory()->create([
        'category_id' => $this->category->id,
        'name' => 'Kopi Susu',
        'price' => 25000,
    ]);

    $this->shift = riwayatShift($this->kasir, '2026-11-22');
    $this->pendingOrder = riwayatOrder($this->shift, $this->kasir, '2026-11-22', OrderStatus::MenungguBayar, null, 25000, $this->product);
    $this->paidOrder = riwayatOrder($this->shift, $this->kasir, '2026-11-22', OrderStatus::Selesai, PaymentMethod::Tunai, 50000, $this->product, ['table_label' => 'Meja 2']);
    $this->qrisOrder = riwayatOrder($this->shift, $this->kasir, '2026-11-22', OrderStatus::Antre, PaymentMethod::Qris, 30000, $this->product);

    $this->closedShift = riwayatShift($this->kasirLain, '2026-11-21', ShiftStatus::Closed);
    $this->closedOrder = riwayatOrder($this->closedShift, $this->kasirLain, '2026-11-21', OrderStatus::Selesai, PaymentMethod::Tunai, 40000, $this->product);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('mengatur akses riwayat per role', function () {
    $this->actingAs($this->kasir)->get(route('kasir.riwayat.index'))->assertOk();
    $this->actingAs($this->owner)->get(route('kasir.riwayat.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('kasir.riwayat.index'))->assertOk();

    $this->actingAs($this->barista)->get(route('kasir.riwayat.index'))->assertForbidden();
    $this->actingAs($this->barista)->get(route('kasir.riwayat.show', $this->paidOrder))->assertForbidden();

    $shiftLain = riwayatShift($this->kasirLain, '2026-11-22');
    $orderLain = riwayatOrder($shiftLain, $this->kasirLain, '2026-11-22', OrderStatus::Selesai, PaymentMethod::Tunai, 15000, $this->product);

    $this->actingAs($this->kasir)->get(route('kasir.riwayat.show', $orderLain))->assertForbidden();
    $this->actingAs($this->owner)->get(route('kasir.riwayat.show', $orderLain))->assertOk();

    $this->app['auth']->forgetUser();
    $this->get(route('kasir.riwayat.index'))->assertRedirect(route('login'));
});

it('kasir hanya melihat order miliknya sementara owner melihat semua', function () {
    $emptyFilters = [
        'start' => null, 'end' => null, 'status' => null, 'method' => null, 'cashier' => null, 'q' => null,
    ];

    $kasirResult = app(RiwayatService::class)->orders($emptyFilters, $this->kasir);
    $ownerResult = app(RiwayatService::class)->orders($emptyFilters, $this->owner);

    expect($kasirResult->total())->toBe(3)
        ->and($ownerResult->total())->toBe(4);

    $this->actingAs($this->kasir)
        ->get(route('kasir.riwayat.index'))
        ->assertOk()
        ->assertDontSee($this->kasirLain->name);
});

it('menyaring riwayat berdasarkan tanggal, status, metode, kasir, dan pencarian', function () {
    $filters = [
        'start' => '2026-11-22',
        'end' => '2026-11-22',
        'status' => 'selesai',
        'method' => 'tunai',
        'cashier' => (string) $this->kasir->id,
        'q' => 'Meja 2',
    ];

    $result = app(RiwayatService::class)->orders($filters, $this->owner);

    expect($result->total())->toBe(1)
        ->and($result->first()->id)->toBe($this->paidOrder->id);

    $this->actingAs($this->owner)
        ->get(route('kasir.riwayat.index', $filters))
        ->assertOk()
        ->assertSee('1 order');
});

it('detail menampilkan item, catatan, pembayaran, dan riwayat status', function () {
    $this->actingAs($this->owner)
        ->get(route('kasir.riwayat.show', $this->paidOrder))
        ->assertOk()
        ->assertSee('Kopi Susu')
        ->assertSee('Catatan order')
        ->assertSee('Pembayaran diterima')
        ->assertSee('Masuk antrean barista')
        ->assertSee('Rp 50.000');
});

it('cetak ulang memakai label SALINAN dan tercatat di audit log', function () {
    $this->actingAs($this->owner)
        ->get(route('kasir.riwayat.reprint', $this->paidOrder))
        ->assertOk()
        ->assertSee('SALINAN')
        ->assertSee('#'.$this->paidOrder->order_no);

    $log = AuditLog::query()
        ->where('action', AuditAction::ReceiptReprinted->value)
        ->where('entity_id', $this->paidOrder->id)
        ->firstOrFail();

    expect($log->user_id)->toBe($this->owner->id)
        ->and($log->meta['label'])->toBe('SALINAN');

    $this->actingAs($this->kasir)
        ->get(route('kasir.riwayat.reprint', $this->qrisOrder))
        ->assertOk()
        ->assertSee('SALINAN');

    expect(AuditLog::query()->where('action', AuditAction::ReceiptReprinted->value)->count())->toBe(2);
});

it('kasir hanya bisa membatalkan order menunggu bayar miliknya', function () {
    $this->actingAs($this->kasir)
        ->patch(route('kasir.orders.cancel', $this->pendingOrder))
        ->assertRedirect(route('kasir.index'));

    expect($this->pendingOrder->fresh()->status)->toBe(OrderStatus::Dibatalkan);

    $this->actingAs($this->kasir)
        ->patch(route('kasir.orders.cancel', $this->paidOrder))
        ->assertRedirect(route('kasir.index'))
        ->assertSessionHas('error');

    expect($this->paidOrder->fresh()->status)->toBe(OrderStatus::Selesai);

    $log = AuditLog::query()
        ->where('action', AuditAction::OrderCancelled->value)
        ->where('entity_id', $this->pendingOrder->id)
        ->firstOrFail();

    expect($log->user_id)->toBe($this->kasir->id);
});

it('kasir tidak bisa memakai form pembatalan order lunas', function () {
    $this->actingAs($this->kasir)
        ->post(route('kasir.riwayat.cancel', $this->paidOrder), [
            'reason' => 'Salah pesan pelanggan',
            'confirm' => 1,
        ])
        ->assertForbidden();

    expect($this->paidOrder->fresh()->status)->toBe(OrderStatus::Selesai);
});

it('alasan dan konfirmasi wajib untuk pembatalan order lunas', function () {
    $this->actingAs($this->owner)
        ->post(route('kasir.riwayat.cancel', $this->paidOrder), ['confirm' => 1])
        ->assertSessionHasErrors(['reason']);

    $this->actingAs($this->owner)
        ->post(route('kasir.riwayat.cancel', $this->paidOrder), [
            'reason' => 'Salah pesan pelanggan',
        ])
        ->assertSessionHasErrors(['confirm']);

    expect($this->paidOrder->fresh()->status)->toBe(OrderStatus::Selesai);
});

it('pembatalan owner mengubah rekap, expected cash, dan audit log', function () {
    $shift = $this->shift->fresh();

    expect(app(ClosingService::class)->preview($shift)['expected_cash'])->toBe(150000);
    expect(app(ReportService::class)->report([
        'period' => 'today', 'start' => null, 'end' => null, 'method' => null, 'status' => null,
    ])['summary']['revenue'])->toBe(80000);

    $this->actingAs($this->owner)
        ->post(route('kasir.riwayat.cancel', $this->paidOrder), [
            'reason' => 'Pelanggan membatalkan pesanan',
            'confirm' => 1,
        ])
        ->assertRedirect(route('kasir.riwayat.show', $this->paidOrder));

    $order = $this->paidOrder->fresh();

    expect($order->status)->toBe(OrderStatus::Dibatalkan)
        ->and($order->cancelled_by)->toBe($this->owner->id)
        ->and($order->cancel_reason)->toBe('Pelanggan membatalkan pesanan')
        ->and($order->cancelled_at->format('Y-m-d'))->toBe('2026-11-22');

    expect(app(ClosingService::class)->preview($shift->fresh())['expected_cash'])->toBe(100000);
    expect(app(ReportService::class)->report([
        'period' => 'today', 'start' => null, 'end' => null, 'method' => null, 'status' => null,
    ])['summary']['revenue'])->toBe(30000);

    $log = AuditLog::query()
        ->where('action', AuditAction::OrderCancelled->value)
        ->where('entity_id', $this->paidOrder->id)
        ->firstOrFail();

    expect($log->user_id)->toBe($this->owner->id)
        ->and($log->meta['scope'])->toBe('paid')
        ->and($log->meta['reason'])->toBe('Pelanggan membatalkan pesanan');
});

it('menolak pembatalan order pada shift yang sudah ditutup', function () {
    $this->actingAs($this->admin)
        ->post(route('kasir.riwayat.cancel', $this->closedOrder), [
            'reason' => 'Pelanggan membatalkan pesanan',
            'confirm' => 1,
        ])
        ->assertRedirect(route('kasir.riwayat.show', $this->closedOrder))
        ->assertSessionHas('error');

    expect($this->closedOrder->fresh()->status)->toBe(OrderStatus::Selesai);
});

it('halaman audit log hanya untuk owner dan admin serta bisa difilter', function () {
    $audit = app(AuditService::class);

    $audit->log(AuditAction::OrderCancelled->value, $this->owner, 'order', $this->paidOrder->id, ['scope' => 'paid']);
    $audit->log(AuditAction::LoginFailed->value, $this->kasir, null, null, ['reason' => 'invalid_credentials']);

    $this->actingAs($this->kasir)->get(route('audit.index'))->assertForbidden();
    $this->actingAs($this->barista)->get(route('audit.index'))->assertForbidden();

    $this->actingAs($this->owner)
        ->get(route('audit.index', [
            'action' => 'order_cancelled',
            'user_id' => (string) $this->owner->id,
        ]))
        ->assertOk()
        ->assertSee('Pembatalan order')
        ->assertSee($this->owner->name)
        ->assertDontSee('invalid_credentials')
        ->assertDontSee('Hapus log')
        ->assertDontSee('Ubah log');

    $this->actingAs($this->admin)->get(route('audit.index'))->assertOk();
});
