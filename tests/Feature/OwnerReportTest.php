<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

function ownerReportShift(User $cashier, string $date, array $attributes = []): Shift
{
    return Shift::factory()->create(array_merge([
        'cashier_id' => $cashier->id,
        'business_date' => $date,
        'opened_at' => Carbon::parse($date.' 07:00:00'),
        'closed_at' => Carbon::parse($date.' 15:00:00'),
        'status' => ShiftStatus::Closed,
    ], $attributes));
}

function ownerReportOrder(
    Shift $shift,
    User $cashier,
    string $date,
    OrderStatus $status,
    ?PaymentMethod $method,
    int $total,
    Product $product,
    int $quantity = 1,
    array $attributes = [],
): Order {
    static $sequence = 0;
    $sequence++;

    /** @var Order $order */
    $order = Order::factory()->create(array_merge([
        'shift_id' => $shift->id,
        'business_date' => $date,
        'order_no' => 'R'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT),
        'status' => $status,
        'subtotal' => $total,
        'total' => $total,
        'created_by' => $cashier->id,
        'paid_at' => $status === OrderStatus::MenungguBayar ? null : Carbon::parse($date.' 10:30:00'),
    ], $attributes));

    if ($method !== null) {
        Payment::query()->create([
            'order_id' => $order->id,
            'method' => $method,
            'amount_due' => $total,
            'amount_tendered' => $total,
            'change_amount' => 0,
            'received_by' => $cashier->id,
            'paid_at' => Carbon::parse($date.' 10:30:00'),
        ]);
    }

    $order->items()->create([
        'product_id' => $product->id,
        'name_snapshot' => $product->name,
        'price_snapshot' => (int) ($total / max(1, $quantity)),
        'quantity' => $quantity,
        'line_total' => $total,
    ]);

    return $order;
}

beforeEach(function () {
    Cache::flush();
    Carbon::setTestNow('2026-11-22 10:30:00');

    $this->owner = User::factory()->role(Role::Owner)->create();
    $this->kasir = User::factory()->role(Role::Kasir)->create();
    $this->category = Category::factory()->create(['name' => 'Kopi', 'is_active' => true]);
    $this->latte = Product::factory()->create([
        'category_id' => $this->category->id,
        'name' => 'Kopi Latte',
        'price' => 25000,
    ]);
    $this->americano = Product::factory()->create([
        'category_id' => $this->category->id,
        'name' => 'Americano',
        'price' => 15000,
    ]);

    $this->shiftToday = ownerReportShift($this->kasir, '2026-11-22', [
        'opening_cash' => 100000,
        'expected_cash' => 150000,
        'counted_cash' => 148000,
        'variance' => -2000,
        'variance_note' => 'Kurang kembalian',
        'cash_sales' => 50000,
    ]);

    ownerReportOrder($this->shiftToday, $this->kasir, '2026-11-22', OrderStatus::Antre, PaymentMethod::Tunai, 50000, $this->latte, 2);
    ownerReportOrder($this->shiftToday, $this->kasir, '2026-11-22', OrderStatus::Selesai, PaymentMethod::Qris, 30000, $this->americano);
    ownerReportOrder($this->shiftToday, $this->kasir, '2026-11-22', OrderStatus::Proses, PaymentMethod::Transfer, 20000, $this->latte);
    $this->cancelledOrder = ownerReportOrder($this->shiftToday, $this->kasir, '2026-11-22', OrderStatus::Dibatalkan, PaymentMethod::Tunai, 15000, $this->americano);
    ownerReportOrder($this->shiftToday, $this->kasir, '2026-11-22', OrderStatus::MenungguBayar, null, 99999, $this->americano);

    $shiftYesterday = ownerReportShift($this->kasir, '2026-11-21');
    ownerReportOrder($shiftYesterday, $this->kasir, '2026-11-21', OrderStatus::Selesai, PaymentMethod::Tunai, 70000, $this->latte);

    $shiftWeek = ownerReportShift($this->kasir, '2026-11-16');
    ownerReportOrder($shiftWeek, $this->kasir, '2026-11-16', OrderStatus::Selesai, PaymentMethod::Qris, 40000, $this->americano);

    $shiftMonth = ownerReportShift($this->kasir, '2026-11-01');
    ownerReportOrder($shiftMonth, $this->kasir, '2026-11-01', OrderStatus::Selesai, PaymentMethod::Tunai, 60000, $this->latte);

    $shiftLastMonth = ownerReportShift($this->kasir, '2026-10-31');
    ownerReportOrder($shiftLastMonth, $this->kasir, '2026-10-31', OrderStatus::Selesai, PaymentMethod::Transfer, 55000, $this->americano);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('membatasi seluruh halaman rekap hanya untuk owner', function () {
    $this->actingAs($this->owner)
        ->get(route('owner.index'))
        ->assertOk()
        ->assertSee('Rekap Penjualan');

    foreach ([Role::Kasir, Role::Barista, Role::Admin] as $role) {
        $user = User::factory()->role($role)->create();

        $this->actingAs($user)->get(route('owner.index'))->assertForbidden();
        $this->actingAs($user)->get(route('owner.rekap.export'))->assertForbidden();
        $this->actingAs($user)->get(route('owner.orders.show', $this->cancelledOrder))->assertForbidden();
    }

    $this->app['auth']->forgetUser();
    $this->get(route('owner.index'))->assertRedirect(route('login'));
});

it('menghitung omzet, rata-rata, dan order dibatalkan dengan benar', function () {
    $report = app(ReportService::class)->report([
        'period' => 'today',
        'start' => null,
        'end' => null,
        'method' => null,
        'status' => null,
    ]);

    expect($report['summary']['revenue'])->toBe(100000)
        ->and($report['summary']['transactions'])->toBe(3)
        ->and($report['summary']['average'])->toBe(33333)
        ->and($report['summary']['cancelled_count'])->toBe(1)
        ->and($report['summary']['cancelled_value'])->toBe(15000);

    $this->actingAs($this->owner)
        ->get(route('owner.index'))
        ->assertOk()
        ->assertSee('Rp 100.000')
        ->assertSee('Rp 33.333')
        ->assertSee('1 order')
        ->assertSee('Rp 15.000');
});

it('membagi omzet per metode pembayaran dan menjumlahkan ke total', function () {
    $report = app(ReportService::class)->report([
        'period' => 'today',
        'start' => null,
        'end' => null,
        'method' => null,
        'status' => null,
    ]);

    $methods = collect($report['methods'])->keyBy('key');

    expect($methods['tunai']['total'])->toBe(50000)
        ->and($methods['tunai']['percentage'])->toBe(50.0)
        ->and($methods['qris']['total'])->toBe(30000)
        ->and($methods['qris']['percentage'])->toBe(30.0)
        ->and($methods['transfer']['total'])->toBe(20000)
        ->and($methods['transfer']['percentage'])->toBe(20.0)
        ->and(collect($report['methods'])->sum('total'))->toBe($report['summary']['revenue']);
});

it('membatasi periode berdasarkan business_date', function (string $period, ?string $start, ?string $end, int $revenue, int $transactions) {
    $report = app(ReportService::class)->report([
        'period' => $period,
        'start' => $start,
        'end' => $end,
        'method' => null,
        'status' => null,
    ]);

    expect($report['summary']['revenue'])->toBe($revenue)
        ->and($report['summary']['transactions'])->toBe($transactions);
})->with([
    'today' => ['today', null, null, 100000, 3],
    'yesterday' => ['yesterday', null, null, 70000, 1],
    '7 hari' => ['7d', null, null, 210000, 5],
    'bulan ini' => ['this_month', null, null, 270000, 6],
    'bulan lalu' => ['last_month', null, null, 55000, 1],
    'kustom' => ['custom', '2026-11-16', '2026-11-21', 110000, 2],
]);

it('menyiapkan produk terlaris, kategori, dan rekap shift', function () {
    $report = app(ReportService::class)->report([
        'period' => 'today',
        'start' => null,
        'end' => null,
        'method' => null,
        'status' => null,
    ]);

    expect($report['products'][0]['name'])->toBe('Kopi Latte')
        ->and($report['products'][0]['quantity'])->toBe(3)
        ->and($report['products'][0]['revenue'])->toBe(70000)
        ->and($report['categories'][0]['name'])->toBe('Kopi')
        ->and($report['categories'][0]['quantity'])->toBe(4)
        ->and($report['categories'][0]['revenue'])->toBe(100000);

    $shift = collect($report['shifts'])->firstWhere('id', $this->shiftToday->id);

    expect($shift['cash_sales'])->toBe(50000)
        ->and($shift['variance'])->toBe(-2000)
        ->and($shift['variance_note'])->toBe('Kurang kembalian');
});

it('menyaring dan membagi daftar transaksi serta membuka detail order', function () {
    for ($i = 0; $i < 16; $i++) {
        ownerReportOrder($this->shiftToday, $this->kasir, '2026-11-22', OrderStatus::Selesai, PaymentMethod::Qris, 10000, $this->americano);
    }

    $filters = [
        'period' => 'today',
        'start' => null,
        'end' => null,
        'method' => 'qris',
        'status' => 'selesai',
    ];

    $pageOne = app(ReportService::class)->report($filters, 1)['transactions'];
    $pageTwo = app(ReportService::class)->report($filters, 2)['transactions'];

    expect($pageOne->total())->toBe(17)
        ->and($pageOne->count())->toBe(15)
        ->and($pageTwo->count())->toBe(2);

    $this->actingAs($this->owner)
        ->get(route('owner.index', $filters))
        ->assertOk()
        ->assertSee('17 transaksi');

    $target = $pageOne->first();

    $this->actingAs($this->owner)
        ->get(route('owner.orders.show', $target))
        ->assertOk()
        ->assertSee('Detail Order #'.$target->order_no)
        ->assertSee('Americano')
        ->assertSee('Rp 10.000');
});

it('mengekspor CSV berbasis BOM dengan pemisah titik koma dan aman untuk Excel', function () {
    ownerReportOrder($this->shiftToday, $this->kasir, '2026-11-22', OrderStatus::Selesai, PaymentMethod::Tunai, 1000, $this->americano, 1, [
        'note' => '=SUM(1)',
    ]);

    $response = $this->actingAs($this->owner)
        ->get(route('owner.rekap.export', ['period' => 'today']))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $content = (string) $response->getContent();

    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue()
        ->and(str_contains($content, '"Tanggal";"No Order";"Status"'))->toBeTrue()
        ->and(str_contains($content, '"Dibatalkan"'))->toBeTrue()
        ->and(str_contains($content, "\"'=SUM(1)\""))->toBeTrue()
        ->and(str_contains($content, "\n"))->toBeTrue();

    $response->assertHeader('Content-Disposition', 'attachment; filename="rekap-2026-11-22-2026-11-22.csv"');
});
