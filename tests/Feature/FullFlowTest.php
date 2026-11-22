<?php

use App\Enums\AuditAction;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\ClosingService;
use App\Services\ReportService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * @param  array<int, array{product_id: int, qty: int, note?: string|null}>  $items
 * @return array<string, mixed>
 */
function qaFullFlowPayload(string $token, array $items, array $overrides = []): array
{
    return array_merge([
        'client_token' => $token,
        'order_type' => 'dine_in',
        'table_label' => 'Meja 1',
        'customer_name' => '',
        'note' => '',
        'cart' => json_encode($items),
    ], $overrides);
}

/**
 * @return array<int, array{denomination: int, quantity: int}>
 */
function qaFullFlowDenominations(int $amount): array
{
    $rows = [];

    foreach ([100000, 50000, 20000, 10000, 5000, 2000, 1000] as $denomination) {
        $quantity = intdiv($amount, $denomination);
        $amount %= $denomination;
        $rows[] = ['denomination' => $denomination, 'quantity' => $quantity];
    }

    if ($amount !== 0) {
        throw new InvalidArgumentException('Jumlah tidak bisa dipecah dengan denominasi yang tersedia.');
    }

    return $rows;
}

/**
 * @param  array<string, int>  $products
 * @return array<int, array{product_id: int, qty: int, note: string|null}>
 */
function qaFullFlowCart(array $products, array $lines): array
{
    $cart = [];

    foreach ($lines as $code => $qty) {
        $cart[] = [
            'product_id' => $products[$code],
            'qty' => $qty,
            'note' => null,
        ];
    }

    return $cart;
}

beforeEach(function () {
    Cache::flush();
    Carbon::setTestNow('2026-11-22 08:00:00');

    foreach ([
        'store_name' => 'Kedai QA',
        'store_address' => 'Jl. Pengujian 1',
        'store_phone' => '081234567890',
        'receipt_footer' => 'Terima kasih.',
        'paper_width' => '58',
        'auto_print_receipt' => '0',
        'denominations' => json_encode([100000, 50000, 20000, 10000, 5000, 2000, 1000]),
        'late_threshold_minutes' => '10',
        'poll_interval_seconds' => '4',
        'catalog_version' => '1',
    ] as $key => $value) {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    $this->kasir = User::factory()->role(Role::Kasir)->create(['password' => 'Password123!']);
    $this->barista = User::factory()->role(Role::Barista)->create(['password' => 'Password123!']);
    $this->owner = User::factory()->role(Role::Owner)->create(['password' => 'Password123!']);
    $this->admin = User::factory()->role(Role::Admin)->create(['password' => 'Password123!']);

    $this->seed([CategorySeeder::class, ProductSeeder::class]);
    $this->products = Product::query()->pluck('id', 'code')->all();
});

afterEach(function () {
    Carbon::setTestNow();
});

it('menjalankan alur penuh buka shift, pesan, tiga metode bayar, barista, closing, dan rekap', function () {
    $this->post(route('login.store'), [
        'username' => $this->kasir->username,
        'password' => 'Password123!',
    ])->assertRedirect(route('kasir.index'));

    $this->post(route('kasir.shift.store'), ['opening_cash' => '150.000'])
        ->assertRedirect(route('kasir.index'));

    /** @var Shift $shift */
    $shift = Shift::query()->firstOrFail();

    expect($shift->opening_cash)->toBe(150000)
        ->and($shift->status)->toBe(ShiftStatus::Open);

    $cashToken = (string) Str::uuid();
    $cashPayload = qaFullFlowPayload($cashToken, qaFullFlowCart($this->products, [
        'KOP-001' => 2,
        'MAK-003' => 1,
    ]), ['table_label' => 'Meja 3']);

    $this->post(route('kasir.orders.store'), $cashPayload)
        ->assertRedirect(route('kasir.payment.show', Order::query()->where('client_token', $cashToken)->firstOrFail()));

    $this->post(route('kasir.orders.store'), $cashPayload)
        ->assertRedirect(route('kasir.payment.show', Order::query()->where('client_token', $cashToken)->firstOrFail()));

    expect(Order::query()->count())->toBe(1);

    /** @var Order $cashOrder */
    $cashOrder = Order::query()->where('client_token', $cashToken)->firstOrFail();

    expect($cashOrder->total)->toBe(40000)
        ->and($cashOrder->status)->toBe(OrderStatus::MenungguBayar);

    $qrisToken = (string) Str::uuid();
    $this->post(route('kasir.orders.store'), qaFullFlowPayload($qrisToken, qaFullFlowCart($this->products, [
        'KOP-002' => 1,
        'DES-001' => 1,
    ]), [
        'order_type' => 'takeaway',
        'table_label' => '',
        'customer_name' => 'Bu Sari',
    ]))->assertRedirect();

    /** @var Order $qrisOrder */
    $qrisOrder = Order::query()->where('client_token', $qrisToken)->firstOrFail();

    $transferToken = (string) Str::uuid();
    $this->post(route('kasir.orders.store'), qaFullFlowPayload($transferToken, qaFullFlowCart($this->products, [
        'KOP-003' => 1,
        'KOP-005' => 1,
    ]), ['table_label' => 'Meja 5']))->assertRedirect();

    /** @var Order $transferOrder */
    $transferOrder = Order::query()->where('client_token', $transferToken)->firstOrFail();

    expect($qrisOrder->total)->toBe(27000)
        ->and($transferOrder->total)->toBe(30000);

    $cashPaymentPayload = ['method' => 'tunai', 'amount_tendered' => '50.000'];

    $this->post(route('kasir.payment.store', $cashOrder), $cashPaymentPayload)
        ->assertRedirect(route('kasir.struk.show', $cashOrder));

    $this->post(route('kasir.payment.store', $cashOrder), $cashPaymentPayload)
        ->assertRedirect(route('kasir.struk.show', $cashOrder));

    $this->post(route('kasir.payment.store', $qrisOrder), [
        'method' => 'qris',
        'reference' => 'QR-FLOW-1',
    ])->assertRedirect(route('kasir.struk.show', $qrisOrder));

    $this->post(route('kasir.payment.store', $transferOrder), [
        'method' => 'transfer',
        'reference' => 'TRF-FLOW-1',
    ])->assertRedirect(route('kasir.struk.show', $transferOrder));

    expect(Payment::query()->count())->toBe(3)
        ->and($cashOrder->fresh()->payment->change_amount)->toBe(10000)
        ->and($qrisOrder->fresh()->payment->change_amount)->toBe(0)
        ->and($transferOrder->fresh()->payment->change_amount)->toBe(0)
        ->and($cashOrder->fresh()->order_no)->toBe('0001')
        ->and($qrisOrder->fresh()->order_no)->toBe('0002')
        ->and($transferOrder->fresh()->order_no)->toBe('0003')
        ->and(collect([$cashOrder, $qrisOrder, $transferOrder])->every(
            fn (Order $order): bool => $order->fresh()->status === OrderStatus::Antre
        ))->toBeTrue();

    $this->actingAs($this->barista)
        ->getJson(route('barista.orders'))
        ->assertOk()
        ->assertJsonPath('counts.antre', 3)
        ->assertJsonPath('orders.0.order_no', '0001');

    foreach ([$cashOrder, $qrisOrder, $transferOrder] as $order) {
        $this->actingAs($this->barista)
            ->postJson(route('barista.orders.start', $order))
            ->assertOk()
            ->assertJsonPath('order.status', 'proses');

        $this->actingAs($this->barista)
            ->postJson(route('barista.orders.finish', $order))
            ->assertOk()
            ->assertJsonPath('order.status', 'selesai');
    }

    $paidIds = [$cashOrder->id, $qrisOrder->id, $transferOrder->id];

    expect((int) OrderItem::query()->whereIn('order_id', $paidIds)->sum('line_total'))->toBe(97000)
        ->and((int) Payment::query()->sum('amount_due'))->toBe(97000);

    $report = app(ReportService::class)->report([
        'period' => 'today',
        'start' => null,
        'end' => null,
        'method' => null,
        'status' => null,
    ]);

    $methods = collect($report['methods'])->keyBy('key');

    expect($report['summary']['revenue'])->toBe(97000)
        ->and($report['summary']['transactions'])->toBe(3)
        ->and($methods['tunai']['total'])->toBe(40000)
        ->and($methods['qris']['total'])->toBe(27000)
        ->and($methods['transfer']['total'])->toBe(30000)
        ->and(collect($report['methods'])->sum('total'))->toBe(97000)
        ->and((int) collect($report['products'])->sum('revenue'))->toBe(97000);

    $this->actingAs($this->owner)
        ->get(route('owner.index', ['period' => 'today']))
        ->assertOk()
        ->assertSee('Rp 97.000')
        ->assertSee('3 transaksi')
        ->assertSee('QRIS')
        ->assertSee('Transfer Bank');

    $this->actingAs($this->kasir)
        ->get(route('kasir.struk.show', $cashOrder))
        ->assertOk()
        ->assertSee('Kedai QA')
        ->assertSee('#0001')
        ->assertSee('Rp 10.000');

    $this->actingAs($this->owner)
        ->get(route('kasir.riwayat.reprint', $cashOrder))
        ->assertOk()
        ->assertSee('SALINAN');

    $closingToken = (string) Str::uuid();
    $closingPayload = [
        'client_token' => $closingToken,
        'denominations' => qaFullFlowDenominations(190000),
        'variance_note' => '',
        'confirm_in_progress' => '0',
    ];

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $shift), $closingPayload)
        ->assertRedirect(route('kasir.closing.summary', $shift));

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $shift), $closingPayload)
        ->assertRedirect(route('kasir.closing.summary', $shift));

    $shift->refresh();

    expect($shift->status)->toBe(ShiftStatus::Closed)
        ->and($shift->cash_sales)->toBe(40000)
        ->and($shift->qris_total)->toBe(27000)
        ->and($shift->transfer_total)->toBe(30000)
        ->and($shift->expected_cash)->toBe(190000)
        ->and($shift->counted_cash)->toBe(190000)
        ->and($shift->variance)->toBe(0)
        ->and(AuditLog::query()->where('action', AuditAction::ShiftClosed->value)->count())->toBe(1)
        ->and(AuditLog::query()->where('action', AuditAction::ReceiptReprinted->value)->count())->toBe(1);

    $this->actingAs($this->kasir)
        ->get(route('kasir.closing.summary', $shift))
        ->assertOk()
        ->assertSee('RINGKASAN TUTUP SHIFT')
        ->assertSee('Sesuai');
});

it('membatalkan order menunggu bayar sehingga tidak masuk antrean, rekap, atau kas seharusnya', function () {
    $this->actingAs($this->kasir)
        ->post(route('kasir.shift.store'), ['opening_cash' => '150.000'])
        ->assertRedirect(route('kasir.index'));

    /** @var Shift $shift */
    $shift = Shift::query()->firstOrFail();
    $token = (string) Str::uuid();

    $this->post(route('kasir.orders.store'), qaFullFlowPayload($token, qaFullFlowCart($this->products, [
        'KOP-001' => 1,
        'MAK-003' => 1,
    ])))->assertRedirect();

    /** @var Order $order */
    $order = Order::query()->where('client_token', $token)->firstOrFail();

    $this->patch(route('kasir.orders.cancel', $order))
        ->assertRedirect(route('kasir.index'));

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Dibatalkan)
        ->and($order->cancelled_by)->toBe($this->kasir->id)
        ->and(Payment::query()->count())->toBe(0);

    $this->actingAs($this->barista)
        ->getJson(route('barista.orders'))
        ->assertOk()
        ->assertJsonPath('counts.antre', 0)
        ->assertJsonPath('orders.0.status', 'dibatalkan')
        ->assertJsonPath('orders.0.cancel_reason', 'Dibatalkan kasir sebelum pembayaran.');

    $report = app(ReportService::class)->report([
        'period' => 'today',
        'start' => null,
        'end' => null,
        'method' => null,
        'status' => null,
    ]);

    expect($report['summary']['revenue'])->toBe(0)
        ->and($report['summary']['transactions'])->toBe(0)
        ->and($report['summary']['cancelled_count'])->toBe(1);

    $preview = app(ClosingService::class)->preview($shift->fresh());

    expect($preview['cash_sales'])->toBe(0)
        ->and($preview['expected_cash'])->toBe(150000)
        ->and($preview['pending_count'])->toBe(0)
        ->and($preview['can_close'])->toBeTrue();

    $log = AuditLog::query()->where('action', AuditAction::OrderCancelled->value)->firstOrFail();

    expect($log->meta['old']['status'])->toBe('menunggu_bayar')
        ->and($log->meta['new']['status'])->toBe('dibatalkan');
});

it('mengizinkan owner membatalkan order lunas dengan alasan dan memperbarui semua angka', function () {
    $this->actingAs($this->kasir)
        ->post(route('kasir.shift.store'), ['opening_cash' => '150.000'])
        ->assertRedirect(route('kasir.index'));

    /** @var Shift $shift */
    $shift = Shift::query()->firstOrFail();
    $token = (string) Str::uuid();

    $this->post(route('kasir.orders.store'), qaFullFlowPayload($token, qaFullFlowCart($this->products, [
        'KOP-001' => 1,
        'MAK-003' => 1,
    ])))->assertRedirect();

    /** @var Order $order */
    $order = Order::query()->where('client_token', $token)->firstOrFail();

    $this->post(route('kasir.payment.store', $order), [
        'method' => 'tunai',
        'amount_tendered' => '25000',
    ])->assertRedirect(route('kasir.struk.show', $order));

    expect(app(ReportService::class)->report([
        'period' => 'today', 'start' => null, 'end' => null, 'method' => null, 'status' => null,
    ])['summary']['revenue'])->toBe(25000);

    $this->actingAs($this->kasir)
        ->post(route('kasir.riwayat.cancel', $order), [
            'reason' => 'Salah pesan',
            'confirm' => 1,
        ])
        ->assertForbidden();

    $this->actingAs($this->owner)
        ->post(route('kasir.riwayat.cancel', $order), ['confirm' => 1])
        ->assertSessionHasErrors('reason');

    $this->actingAs($this->owner)
        ->post(route('kasir.riwayat.cancel', $order), ['reason' => 'Salah pesan'])
        ->assertSessionHasErrors('confirm');

    $this->actingAs($this->owner)
        ->post(route('kasir.riwayat.cancel', $order), [
            'reason' => 'Pelanggan membatalkan pesanan',
            'confirm' => 1,
        ])
        ->assertRedirect(route('kasir.riwayat.show', $order));

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Dibatalkan)
        ->and($order->cancelled_by)->toBe($this->owner->id)
        ->and($order->cancel_reason)->toBe('Pelanggan membatalkan pesanan');

    $report = app(ReportService::class)->report([
        'period' => 'today', 'start' => null, 'end' => null, 'method' => null, 'status' => null,
    ]);

    expect($report['summary']['revenue'])->toBe(0)
        ->and($report['summary']['cancelled_count'])->toBe(1)
        ->and($report['summary']['cancelled_value'])->toBe(25000);

    $preview = app(ClosingService::class)->preview($shift->fresh());

    expect($preview['cash_sales'])->toBe(0)
        ->and($preview['expected_cash'])->toBe(150000);

    $log = AuditLog::query()
        ->where('action', AuditAction::OrderCancelled->value)
        ->where('entity_id', $order->id)
        ->firstOrFail();

    expect($log->user_id)->toBe($this->owner->id)
        ->and($log->meta['scope'])->toBe('paid')
        ->and($log->meta['reason'])->toBe('Pelanggan membatalkan pesanan');
});

it('menjaga batas peran lintas halaman dalam satu sesi simulasi', function () {
    $this->actingAs($this->barista)->get(route('kasir.index'))->assertForbidden();
    $this->actingAs($this->barista)->get(route('owner.index'))->assertForbidden();
    $this->actingAs($this->barista)->get(route('admin.index'))->assertForbidden();

    $this->actingAs($this->kasir)->get(route('owner.index'))->assertForbidden();
    $this->actingAs($this->kasir)->get(route('admin.index'))->assertForbidden();
    $this->actingAs($this->kasir)->postJson(route('barista.orders.start', 999999))->assertForbidden();

    $this->actingAs($this->owner)->get(route('kasir.index'))->assertForbidden();
    $this->actingAs($this->owner)->postJson(route('barista.orders.finish', 999999))->assertForbidden();
    $this->actingAs($this->owner)->get(route('admin.index'))->assertForbidden();

    $this->actingAs($this->admin)->get(route('kasir.index'))->assertForbidden();
    $this->actingAs($this->admin)->postJson(route('barista.orders.start', 999999))->assertForbidden();
    $this->actingAs($this->admin)->get(route('owner.index'))->assertForbidden();

    $this->app['auth']->forgetUser();
    $this->get(route('kasir.index'))->assertRedirect(route('login'));
    $this->get(route('barista.index'))->assertRedirect(route('login'));
    $this->get(route('owner.index'))->assertRedirect(route('login'));
    $this->get(route('admin.index'))->assertRedirect(route('login'));
});
