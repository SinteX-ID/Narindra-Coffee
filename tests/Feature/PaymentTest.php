<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\Order;
use App\Models\OrderCounter;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

function openShiftForPaymentTest(User $cashier): Shift
{
    return app(ShiftService::class)->open($cashier, 100000);
}

function makePendingOrder(Shift $shift, User $cashier, int $total = 32000): Order
{
    /** @var Order $order */
    $order = Order::factory()->create([
        'shift_id' => $shift->id,
        'business_date' => $shift->business_date->toDateString(),
        'created_by' => $cashier->id,
        'status' => OrderStatus::MenungguBayar,
        'subtotal' => $total,
        'total' => $total,
        'table_label' => 'Meja 1',
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'name_snapshot' => 'Kopi Susu',
        'price_snapshot' => $total,
        'quantity' => 1,
        'line_total' => $total,
    ]);

    return $order;
}

beforeEach(function () {
    Cache::flush();

    foreach ([
        'store_name' => 'Kopi Test',
        'store_address' => 'Jl. Mawar 1',
        'store_phone' => '08123456789',
        'receipt_footer' => 'Terima kasih telah berkunjung.',
        'paper_width' => '58',
        'auto_print_receipt' => '0',
        'denominations' => '[100000,50000,20000,10000,5000,2000,1000]',
        'catalog_version' => '1',
    ] as $key => $value) {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    $this->kasir = User::factory()->role(Role::Kasir)->create();
    $this->shift = openShiftForPaymentTest($this->kasir);
});

it('menghitung kembalian tunai dan memindahkan order ke antre', function () {
    $order = makePendingOrder($this->shift, $this->kasir, 32000);

    $response = $this->actingAs($this->kasir)
        ->post(route('kasir.payment.store', $order), [
            'method' => 'tunai',
            'amount_tendered' => '50.000',
        ]);

    $response->assertRedirect(route('kasir.struk.show', $order));

    $payment = Payment::query()->firstOrFail();

    expect($payment->amount_due)->toBe(32000)
        ->and($payment->amount_tendered)->toBe(50000)
        ->and($payment->change_amount)->toBe(18000)
        ->and($payment->method)->toBe(PaymentMethod::Tunai);

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Antre)
        ->and($order->order_no)->toBe('0001')
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->queued_at)->not->toBeNull();

    $this->actingAs($this->kasir)
        ->get(route('kasir.struk.show', $order))
        ->assertOk()
        ->assertSee('Kopi Test')
        ->assertSee('#0001')
        ->assertSee('Kopi Susu')
        ->assertSee('Rp 18.000');
});

it('menolak uang tunai yang kurang dari total', function () {
    $order = makePendingOrder($this->shift, $this->kasir, 32000);

    $this->actingAs($this->kasir)
        ->post(route('kasir.payment.store', $order), [
            'method' => 'tunai',
            'amount_tendered' => '31.999',
        ])
        ->assertRedirect(route('kasir.payment.show', $order))
        ->assertSessionHas('error');

    expect(Payment::query()->count())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::MenungguBayar);
});

it('pembayaran yang diulang tidak membuat payment ganda', function () {
    $order = makePendingOrder($this->shift, $this->kasir, 24000);
    $payload = [
        'method' => 'tunai',
        'amount_tendered' => '24000',
    ];

    $first = $this->actingAs($this->kasir)->post(route('kasir.payment.store', $order), $payload);
    $second = $this->actingAs($this->kasir)->post(route('kasir.payment.store', $order), $payload);

    expect(Payment::query()->count())->toBe(1)
        ->and($first->headers->get('Location'))->toBe($second->headers->get('Location'))
        ->and($order->fresh()->order_no)->toBe('0001');
});

it('memberi nomor order berurutan per hari bisnis', function () {
    $first = makePendingOrder($this->shift, $this->kasir, 10000);
    $second = makePendingOrder($this->shift, $this->kasir, 20000);

    foreach ([[$first, 10000], [$second, 20000]] as [$order, $amount]) {
        $this->actingAs($this->kasir)
            ->post(route('kasir.payment.store', $order), [
                'method' => 'tunai',
                'amount_tendered' => (string) $amount,
            ])
            ->assertRedirect(route('kasir.struk.show', $order));
    }

    expect($first->fresh()->order_no)->toBe('0001')
        ->and($second->fresh()->order_no)->toBe('0002');

    $previousDate = now()->subDay()->toDateString();
    $previousShift = Shift::factory()->create([
        'cashier_id' => $this->kasir->id,
        'business_date' => $previousDate,
        'status' => ShiftStatus::Open,
    ]);
    $previousOrder = makePendingOrder($previousShift, $this->kasir, 15000);

    app(PaymentService::class)->pay(
        order: $previousOrder,
        shift: $previousShift,
        cashier: $this->kasir,
        method: PaymentMethod::Tunai,
        amountTendered: 15000,
        reference: null,
    );

    expect($previousOrder->fresh()->order_no)->toBe('0001')
        ->and(OrderCounter::query()->count())->toBe(2);
});

it('menolak pembayaran order dari shift kasir lain', function () {
    $otherKasir = User::factory()->role(Role::Kasir)->create();
    $otherShift = openShiftForPaymentTest($otherKasir);
    $order = makePendingOrder($otherShift, $otherKasir, 20000);

    $this->actingAs($this->kasir)
        ->post(route('kasir.payment.store', $order), [
            'method' => 'tunai',
            'amount_tendered' => '20000',
        ])
        ->assertForbidden();

    expect(Payment::query()->count())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::MenungguBayar);
});

it('qris dan transfer menyimpan kembalian nol serta referensi', function () {
    $qris = makePendingOrder($this->shift, $this->kasir, 45000);

    $this->actingAs($this->kasir)
        ->post(route('kasir.payment.store', $qris), [
            'method' => 'qris',
            'reference' => 'QR-12345',
        ])
        ->assertRedirect(route('kasir.struk.show', $qris));

    $transfer = makePendingOrder($this->shift, $this->kasir, 70000);

    $this->actingAs($this->kasir)
        ->post(route('kasir.payment.store', $transfer), [
            'method' => 'transfer',
            'reference' => 'TRF-99',
        ])
        ->assertRedirect(route('kasir.struk.show', $transfer));

    $qrisPayment = $qris->fresh()->payment;
    $transferPayment = $transfer->fresh()->payment;

    expect($qrisPayment->method)->toBe(PaymentMethod::Qris)
        ->and($qrisPayment->amount_tendered)->toBe(45000)
        ->and($qrisPayment->change_amount)->toBe(0)
        ->and($qrisPayment->reference)->toBe('QR-12345')
        ->and($transferPayment->method)->toBe(PaymentMethod::Transfer)
        ->and($transferPayment->change_amount)->toBe(0)
        ->and($transferPayment->reference)->toBe('TRF-99');
});

it('halaman pembayaran hanya untuk order menunggu bayar', function () {
    $order = makePendingOrder($this->shift, $this->kasir, 15000);

    $this->actingAs($this->kasir)
        ->get(route('kasir.payment.show', $order))
        ->assertOk()
        ->assertSee('Ringkasan order');

    $this->actingAs($this->kasir)
        ->post(route('kasir.payment.store', $order), [
            'method' => 'tunai',
            'amount_tendered' => '15000',
        ]);

    $this->actingAs($this->kasir)
        ->get(route('kasir.payment.show', $order))
        ->assertRedirect(route('kasir.struk.show', $order));
});

it('struk bisa dipakai ulang dengan label salinan', function () {
    $order = makePendingOrder($this->shift, $this->kasir, 32000);

    $this->actingAs($this->kasir)
        ->post(route('kasir.payment.store', $order), [
            'method' => 'tunai',
            'amount_tendered' => '50000',
        ]);

    $this->actingAs($this->kasir)
        ->get(route('kasir.struk.show', $order))
        ->assertOk()
        ->assertDontSee('SALINAN');

    $this->actingAs($this->kasir)
        ->get(route('kasir.struk.show', $order).'?copy=1')
        ->assertOk()
        ->assertSee('SALINAN');
});

it('pengaturan cetak otomatis tersimpan dan dipakai struk', function () {
    $admin = User::factory()->role(Role::Admin)->create();

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'store_name' => 'Kopi Test',
            'store_address' => 'Jl. Mawar 1',
            'store_phone' => '08123456789',
            'receipt_footer' => 'Terima kasih',
            'paper_width' => '58',
            'denominations' => '100000, 50000, 20000',
            'late_threshold_minutes' => '10',
            'poll_interval_seconds' => '4',
            'auto_print_receipt' => '1',
        ])
        ->assertRedirect(route('admin.settings.edit'));

    expect(setting('auto_print_receipt'))->toBe('1');

    $order = makePendingOrder($this->shift, $this->kasir, 12000);

    $this->actingAs($this->kasir)
        ->post(route('kasir.payment.store', $order), [
            'method' => 'tunai',
            'amount_tendered' => '12000',
        ]);

    $this->actingAs($this->kasir)
        ->get(route('kasir.struk.show', $order))
        ->assertOk()
        ->assertSee("addEventListener('load'", false);
});
