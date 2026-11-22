<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\ShiftStatus;
use App\Exceptions\OrderRejectedException;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<int, array{product_id: int, qty: int, note?: string|null}>  $items
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $items, array $attributes, Shift $shift, User $cashier): Order
    {
        $token = (string) $attributes['client_token'];

        try {
            return DB::transaction(function () use ($items, $attributes, $shift, $cashier, $token): Order {
                $existing = Order::query()->where('client_token', $token)->first();

                if ($existing) {
                    $this->assertOwnedBy($existing, $shift, $cashier);

                    return $existing;
                }

                $preparedItems = [];
                $subtotal = 0;
                $ids = collect($items)->pluck('product_id')->all();

                $products = Product::query()
                    ->select('products.*')
                    ->join('categories', 'categories.id', '=', 'products.category_id')
                    ->whereIn('products.id', $ids)
                    ->where('products.is_active', true)
                    ->where('categories.is_active', true)
                    ->lockForUpdate()
                    ->with('category')
                    ->get()
                    ->keyBy('id');

                foreach ($items as $item) {
                    $product = $products->get($item['product_id']);

                    if (! $product) {
                        throw new OrderRejectedException('Salah satu menu tidak tersedia.');
                    }

                    if ($product->is_sold_out) {
                        throw new OrderRejectedException("Menu {$product->name} sedang habis.");
                    }

                    $lineTotal = (int) $product->price * $item['qty'];
                    $subtotal += $lineTotal;

                    $preparedItems[] = [
                        'product_id' => $product->id,
                        'name_snapshot' => $product->name,
                        'price_snapshot' => (int) $product->price,
                        'quantity' => $item['qty'],
                        'note' => $this->clean($item['note'] ?? null),
                        'line_total' => $lineTotal,
                    ];
                }

                $orderType = $attributes['order_type'] instanceof OrderType
                    ? $attributes['order_type']
                    : OrderType::from((string) $attributes['order_type']);

                $tableLabel = $orderType === OrderType::DineIn
                    ? $this->clean($attributes['table_label'] ?? null)
                    : null;

                if ($orderType === OrderType::DineIn && $tableLabel === null) {
                    throw new OrderRejectedException('Nomor atau nama meja wajib diisi.');
                }

                $order = Order::query()->create([
                    'shift_id' => $shift->id,
                    'business_date' => $shift->business_date->toDateString(),
                    'order_type' => $orderType,
                    'table_label' => $tableLabel,
                    'customer_name' => $orderType === OrderType::Takeaway
                        ? $this->clean($attributes['customer_name'] ?? null)
                        : null,
                    'note' => $this->clean($attributes['note'] ?? null),
                    'status' => OrderStatus::MenungguBayar,
                    'subtotal' => $subtotal,
                    'total' => $subtotal,
                    'created_by' => $cashier->id,
                    'client_token' => $token,
                ]);

                foreach ($preparedItems as $item) {
                    $order->items()->create($item);
                }

                return $order;
            });
        } catch (QueryException $exception) {
            if (! str_contains(strtolower($exception->getMessage()), 'client_token')) {
                throw $exception;
            }

            $existing = Order::query()->where('client_token', $token)->first();

            if ($existing) {
                $this->assertOwnedBy($existing, $shift, $cashier);

                return $existing;
            }

            throw new OrderRejectedException('Client token sudah digunakan.');
        }
    }

    public function cancel(Order $order, Shift $shift, User $cashier): Order
    {
        return DB::transaction(function () use ($order, $shift, $cashier): Order {
            /** @var Order $order */
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $this->assertOwnedBy($order, $shift, $cashier);

            if ($shift->status === ShiftStatus::Closed) {
                throw new OrderRejectedException('Order pada shift yang sudah ditutup tidak bisa dibatalkan.');
            }

            if ($order->status !== OrderStatus::MenungguBayar) {
                throw new OrderRejectedException('Hanya order menunggu bayar yang bisa dibatalkan.');
            }

            $oldStatus = $order->status->value;

            $order->update([
                'status' => OrderStatus::Dibatalkan,
                'cancelled_at' => now(),
                'cancelled_by' => $cashier->id,
                'cancel_reason' => 'Dibatalkan kasir sebelum pembayaran.',
            ]);

            $this->audit->log(
                action: AuditAction::OrderCancelled->value,
                user: $cashier,
                entityType: 'order',
                entityId: $order->id,
                meta: [
                    'old' => ['status' => $oldStatus],
                    'new' => ['status' => OrderStatus::Dibatalkan->value],
                ],
            );

            return $order;
        });
    }

    private function assertOwnedBy(Order $order, Shift $shift, User $cashier): void
    {
        abort_unless(
            $order->shift_id === $shift->id && $order->created_by === $cashier->id,
            403,
            'Order ini bukan milik shift kasir yang sedang aktif.',
        );
    }

    private function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
