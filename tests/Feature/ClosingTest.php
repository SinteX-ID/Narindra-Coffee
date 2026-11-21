<?php

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\ShiftDenomination;
use App\Models\User;
use App\Services\ClosingService;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function openShiftForClosingTest(User $cashier): Shift
{
    return app(ShiftService::class)->open($cashier, 100000);
}

function makeClosingOrder(
    Shift $shift,
    int $total,
    PaymentMethod $method,
    OrderStatus $status = OrderStatus::Antre,
    string $orderNo = '0001',
): Order {
    /** @var Order $order */
    $order = Order::factory()->create([
        'shift_id' => $shift->id,
        'business_date' => $shift->business_date->toDateString(),
        'order_no' => $orderNo,
        'order_type' => OrderType::Takeaway,
        'status' => $status,
        'subtotal' => $total,
        'total' => $total,
        'created_by' => $shift->cashier_id,
        'paid_at' => now()->subMinutes(10),
        'queued_at' => now()->subMinutes(10),
    ]);

    Payment::query()->create([
        'order_id' => $order->id,
        'method' => $method,
        'amount_due' => $total,
        'amount_tendered' => $total,
        'change_amount' => 0,
        'received_by' => $shift->cashier_id,
        'paid_at' => now()->subMinutes(10),
    ]);

    return $order;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function closingPayload(array $overrides = []): array
{
    $payload = [
        'client_token' => Str::uuid()->toString(),
        'denominations' => collect([100000, 50000, 20000, 10000, 5000, 2000, 1000])
            ->map(fn (int $denomination): array => ['denomination' => $denomination, 'quantity' => 0])
            ->all(),
        'variance_note' => '',
        'confirm_in_progress' => '0',
    ];

    return array_replace($payload, $overrides);
}

/**
 * @param  array<int, int>  $quantities
 * @return array<int, array{denomination: int, quantity: int}>
 */
function closingDenominations(array $quantities): array
{
    return collect([100000, 50000, 20000, 10000, 5000, 2000, 1000])
        ->map(fn (int $denomination): array => [
            'denomination' => $denomination,
            'quantity' => $quantities[$denomination] ?? 0,
        ])
        ->values()
        ->all();
}

beforeEach(function () {
    Cache::flush();

    foreach ([
        'store_name' => 'Kopi Test',
        'store_address' => 'Jl. Mawar 1',
        'store_phone' => '08123456789',
        'receipt_footer' => 'Terima kasih telah berkunjung.',
        'paper_width' => '58',
        'denominations' => '[100000,50000,20000,10000,5000,2000,1000]',
    ] as $key => $value) {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    $this->kasir = User::factory()->role(Role::Kasir)->create();
    $this->shift = openShiftForClosingTest($this->kasir);
});

it('menghitung kas seharusnya hanya dari penjualan tunai yang tidak dibatalkan', function () {
    makeClosingOrder($this->shift, 50000, PaymentMethod::Tunai, OrderStatus::Antre, '0001');
    makeClosingOrder($this->shift, 75000, PaymentMethod::Qris, OrderStatus::Selesai, '0002');
    makeClosingOrder($this->shift, 30000, PaymentMethod::Transfer, OrderStatus::Proses, '0003');
    makeClosingOrder($this->shift, 20000, PaymentMethod::Tunai, OrderStatus::Dibatalkan, '0004');

    $preview = app(ClosingService::class)->preview($this->shift);

    expect($preview['opening_cash'])->toBe(100000)
        ->and($preview['cash_sales'])->toBe(50000)
        ->and($preview['qris_total'])->toBe(75000)
        ->and($preview['transfer_total'])->toBe(30000)
        ->and($preview['expected_cash'])->toBe(150000);

    $this->actingAs($this->kasir)
        ->get(route('kasir.closing.index'))
        ->assertOk()
        ->assertSee('Rp 150.000')
        ->assertSee('Rp 75.000')
        ->assertSee('Rp 30.000');
});

it('memblokir closing selama masih ada order menunggu bayar', function () {
    Order::factory()->create([
        'shift_id' => $this->shift->id,
        'business_date' => $this->shift->business_date->toDateString(),
        'status' => OrderStatus::MenungguBayar,
        'total' => 10000,
        'created_by' => $this->kasir->id,
    ]);

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), closingPayload([
            'denominations' => closingDenominations([100000 => 1]),
        ]))
        ->assertSessionHas('error');

    expect($this->shift->fresh()->status)->toBe(ShiftStatus::Open)
        ->and(ShiftDenomination::query()->count())->toBe(0);
});

it('membutuhkan konfirmasi untuk menutup shift dengan order antre atau proses', function () {
    makeClosingOrder($this->shift, 20000, PaymentMethod::Tunai, OrderStatus::Antre, '0001');

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), closingPayload([
            'denominations' => closingDenominations([100000 => 1, 20000 => 1]),
        ]))
        ->assertSessionHas('error');

    expect($this->shift->fresh()->status)->toBe(ShiftStatus::Open);

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), closingPayload([
            'denominations' => closingDenominations([100000 => 1, 20000 => 1]),
            'confirm_in_progress' => '1',
        ]))
        ->assertRedirect(route('kasir.closing.summary', $this->shift));

    expect($this->shift->fresh()->status)->toBe(ShiftStatus::Closed);
});

it('mewajibkan catatan bila uang fisik selisih dan menyimpan rincian closing', function () {
    makeClosingOrder($this->shift, 50000, PaymentMethod::Tunai, OrderStatus::Antre, '0001');

    $payload = closingPayload([
        'denominations' => closingDenominations([100000 => 1]),
        'variance_note' => '',
        'confirm_in_progress' => '1',
    ]);

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), $payload)
        ->assertSessionHas('error');

    expect($this->shift->fresh()->status)->toBe(ShiftStatus::Open);

    $payload['variance_note'] = 'Kembalian kurang satu lembar';

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('kasir.closing.summary', $this->shift));

    $shift = $this->shift->fresh();

    expect($shift->expected_cash)->toBe(150000)
        ->and($shift->cash_sales)->toBe(50000)
        ->and($shift->qris_total)->toBe(0)
        ->and($shift->transfer_total)->toBe(0)
        ->and($shift->counted_cash)->toBe(100000)
        ->and($shift->variance)->toBe(-50000)
        ->and($shift->variance_note)->toBe('Kembalian kurang satu lembar')
        ->and($shift->closed_at)->not->toBeNull();

    expect(ShiftDenomination::query()
        ->where('shift_id', $shift->id)
        ->where('denomination', 100000)
        ->where('quantity', 1)
        ->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'shift_closed')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'cash_variance')->count())->toBe(1);

    $this->actingAs($this->kasir)
        ->get(route('kasir.closing.summary', $shift))
        ->assertOk()
        ->assertSee('RINGKASAN TUTUP SHIFT')
        ->assertSee('Kurang')
        ->assertSee('Kembalian kurang satu lembar');
});

it('idempoten untuk token penutupan yang sama dan menolak token berbeda', function () {
    $payload = closingPayload([
        'denominations' => closingDenominations([100000 => 1]),
    ]);

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), $payload)
        ->assertRedirect(route('kasir.closing.summary', $this->shift));

    $firstClosedAt = $this->shift->fresh()->closed_at?->toDateTimeString();

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), $payload)
        ->assertRedirect(route('kasir.closing.summary', $this->shift));

    expect($this->shift->fresh()->closed_at?->toDateTimeString())->toBe($firstClosedAt)
        ->and(AuditLog::query()->where('action', 'shift_closed')->count())->toBe(1);

    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), closingPayload([
            'denominations' => closingDenominations([100000 => 1]),
        ]))
        ->assertSessionHas('error');

    expect(AuditLog::query()->where('action', 'shift_closed')->count())->toBe(1);
});

it('menolak transaksi baru setelah shift ditutup', function () {
    $this->actingAs($this->kasir)
        ->post(route('kasir.closing.store', $this->shift), closingPayload([
            'denominations' => closingDenominations([100000 => 1]),
        ]))
        ->assertRedirect(route('kasir.closing.summary', $this->shift));

    $product = Product::factory()->create([
        'price' => 10000,
        'is_active' => true,
        'is_sold_out' => false,
    ]);

    $this->actingAs($this->kasir)
        ->post(route('kasir.orders.store'), [
            'client_token' => Str::uuid()->toString(),
            'order_type' => OrderType::DineIn->value,
            'table_label' => 'Meja 1',
            'cart' => json_encode([
                ['product_id' => $product->id, 'qty' => 1, 'note' => null],
            ]),
        ])
        ->assertRedirect(route('kasir.index'))
        ->assertSessionHas('error');

    expect(Order::query()->count())->toBe(0);
});

it('hanya mengizinkan kasir pemilik shift mengakses ringkasan', function () {
    $otherKasir = User::factory()->role(Role::Kasir)->create();

    $this->actingAs($otherKasir)
        ->get(route('kasir.closing.summary', $this->shift))
        ->assertForbidden();
});
