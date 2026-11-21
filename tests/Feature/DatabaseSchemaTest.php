<?php

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderCounter;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('mengisi user, kategori, produk, dan pengaturan default', function () {
    $this->seed();

    expect(User::count())->toBe(4)
        ->and(User::where('username', 'kasir1')->first()->role)->toBe(Role::Kasir)
        ->and(Category::count())->toBe(4)
        ->and(Product::count())->toBe(9)
        ->and(Setting::count())->toBe(11)
        ->and(Setting::where('key', 'paper_width')->first()->value)->toBe('58')
        ->and(Setting::where('key', 'auto_print_receipt')->first()->value)->toBe('0');
});

it('memiliki relasi antar model utama', function () {
    $user = User::factory()->create();
    $shift = Shift::factory()->for($user, 'cashier')->create();
    $order = Order::factory()->for($shift)->for($user, 'createdBy')->create();
    $item = OrderItem::factory()->for($order)->create();
    $payment = Payment::factory()->for($order)->for($user, 'receivedBy')->create();

    expect($shift->cashier->is($user))->toBeTrue()
        ->and($order->shift->is($shift))->toBeTrue()
        ->and($order->createdBy->is($user))->toBeTrue()
        ->and($order->items->first()->is($item))->toBeTrue()
        ->and($order->payment->is($payment))->toBeTrue()
        ->and($payment->receivedBy->is($user))->toBeTrue()
        ->and($user->shifts->first()->is($shift))->toBeTrue();
});

it('meng_cast enum dan uang dengan benar', function () {
    $user = User::factory()->role(Role::Admin)->create();
    $product = Product::factory()->create(['price' => 15000]);
    $shift = Shift::factory()->create(['opening_cash' => 100000, 'variance' => -5000]);
    $order = Order::factory()->create([
        'order_type' => OrderType::Takeaway,
        'status' => OrderStatus::MenungguBayar,
        'total' => 15000,
    ]);
    $payment = Payment::factory()->create(['method' => PaymentMethod::Qris]);

    expect($user->role)->toBe(Role::Admin)
        ->and($product->price)->toBeInt()->toBe(15000)
        ->and($shift->status)->toBe(ShiftStatus::Open)
        ->and($shift->variance)->toBe(-5000)
        ->and($order->order_type)->toBe(OrderType::Takeaway)
        ->and($order->status)->toBe(OrderStatus::MenungguBayar)
        ->and($payment->method)->toBe(PaymentMethod::Qris);
});

it('menjaga keunikan username, kode produk, client_token, dan tanggal bisnis', function () {
    User::factory()->create(['username' => 'kasir1']);
    Product::factory()->create(['code' => 'KOP-001']);
    Order::factory()->create(['client_token' => 'token-1']);
    OrderCounter::factory()->create(['business_date' => '2026-11-21']);

    expect(fn () => User::factory()->create(['username' => 'kasir1']))->toThrow(QueryException::class)
        ->and(fn () => Product::factory()->create(['code' => 'KOP-001']))->toThrow(QueryException::class)
        ->and(fn () => Order::factory()->create(['client_token' => 'token-1']))->toThrow(QueryException::class)
        ->and(fn () => OrderCounter::factory()->create(['business_date' => '2026-11-21']))->toThrow(QueryException::class);
});

it('mengizinkan dua nomor order kosong pada tanggal yang sama', function () {
    $shift = Shift::factory()->create();
    $user = User::factory()->create();

    Order::factory()->create([
        'shift_id' => $shift->id,
        'created_by' => $user->id,
        'business_date' => '2026-11-21',
        'order_no' => null,
    ]);
    Order::factory()->create([
        'shift_id' => $shift->id,
        'created_by' => $user->id,
        'business_date' => '2026-11-21',
        'order_no' => null,
    ]);

    expect(Order::whereDate('business_date', '2026-11-21')->count())->toBe(2);

    Order::factory()->create([
        'shift_id' => $shift->id,
        'created_by' => $user->id,
        'business_date' => '2026-11-21',
        'order_no' => '001',
    ]);

    expect(fn () => Order::factory()->create([
        'shift_id' => $shift->id,
        'created_by' => $user->id,
        'business_date' => '2026-11-21',
        'order_no' => '001',
    ]))->toThrow(QueryException::class);
});

it('menyimpan soft delete produk', function () {
    $product = Product::factory()->create();
    $product->delete();

    expect(Product::find($product->id))->toBeNull()
        ->and(Product::withTrashed()->find($product->id))->not->toBeNull();
});
