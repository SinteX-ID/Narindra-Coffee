<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shift;
use App\Models\User;
use App\Services\ClosingService;
use App\Services\ReportService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    Carbon::setTestNow('2026-11-22 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('membuat dua hari transaksi demo yang bervariasi dan angkanya cocok di rekap', function () {
    $this->seed(DemoSeeder::class);

    expect(Shift::query()->count())->toBe(2)
        ->and(Order::query()->count())->toBe(15)
        ->and(Payment::query()->count())->toBe(13)
        ->and(Order::query()->where('status', OrderStatus::Dibatalkan->value)->count())->toBe(2);

    $today = app(ReportService::class)->report([
        'period' => 'today', 'start' => null, 'end' => null, 'method' => null, 'status' => null,
    ]);

    $yesterday = app(ReportService::class)->report([
        'period' => 'yesterday', 'start' => null, 'end' => null, 'method' => null, 'status' => null,
    ]);

    $todayMethods = collect($today['methods'])->keyBy('key');
    $yesterdayMethods = collect($yesterday['methods'])->keyBy('key');

    expect($today['summary']['revenue'])->toBe(229000)
        ->and($today['summary']['transactions'])->toBe(7)
        ->and($todayMethods['tunai']['total'])->toBe(97000)
        ->and($todayMethods['qris']['total'])->toBe(72000)
        ->and($todayMethods['transfer']['total'])->toBe(60000)
        ->and(collect($today['methods'])->sum('total'))->toBe(229000)
        ->and($yesterday['summary']['revenue'])->toBe(172000)
        ->and($yesterday['summary']['transactions'])->toBe(6)
        ->and($yesterdayMethods['tunai']['total'])->toBe(85000)
        ->and($yesterdayMethods['qris']['total'])->toBe(55000)
        ->and($yesterdayMethods['transfer']['total'])->toBe(32000);

    $shifts = Shift::query()->orderBy('business_date')->get();
    $previews = $shifts->map(fn (Shift $shift): array => app(ClosingService::class)->preview($shift));

    expect($previews[0]['cash_sales'])->toBe(85000)
        ->and($previews[0]['expected_cash'])->toBe(235000)
        ->and($previews[0]['can_close'])->toBeTrue()
        ->and($previews[1]['cash_sales'])->toBe(97000)
        ->and($previews[1]['expected_cash'])->toBe(247000)
        ->and($previews[1]['can_close'])->toBeTrue();

    $closedShifts = $shifts->keyBy(fn (Shift $shift): string => $shift->business_date->toDateString());

    expect($closedShifts->get('2026-11-21')->variance)->toBe(-2000)
        ->and($closedShifts->get('2026-11-21')->variance_note)->toBe('Kembalian kurang satu lembar saat serah terima.')
        ->and($closedShifts->get('2026-11-22')->variance)->toBe(0)
        ->and(setting('store_name'))->toBe('Kedai Kopi');
});

it('dapat dijalankan ulang tanpa menduplikasi data demo', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Shift::query()->count())->toBe(2)
        ->and(Order::query()->count())->toBe(15)
        ->and(Payment::query()->count())->toBe(13)
        ->and(OrderItem::query()->count())->toBe(26)
        ->and(User::query()->where('username', 'kasir1')->count())->toBe(1);
});
