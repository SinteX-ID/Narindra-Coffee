<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ShiftStatus;
use App\Exceptions\StatusConflictException;
use App\Models\Order;
use App\Models\Shift;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BaristaService
{
    public function payload(): array
    {
        $businessDate = $this->businessDate();
        $visibleStatuses = [
            OrderStatus::Antre,
            OrderStatus::Proses,
            OrderStatus::Selesai,
            OrderStatus::Dibatalkan,
        ];

        $orders = Order::query()
            ->whereDate('business_date', $businessDate)
            ->whereIn('status', array_map(
                fn (OrderStatus $status): string => $status->value,
                $visibleStatuses,
            ))
            ->with('items:id,order_id,name_snapshot,quantity,note')
            ->select([
                'id',
                'order_no',
                'order_type',
                'table_label',
                'customer_name',
                'note',
                'status',
                'queued_at',
                'started_at',
                'done_at',
                'cancel_reason',
                'updated_at',
            ])
            ->orderBy('queued_at')
            ->orderBy('id')
            ->get();

        $serialized = $orders->map(fn (Order $order): array => $this->serialize($order))->all();

        $counts = [
            'antre' => $orders->where('status', OrderStatus::Antre)->count(),
            'proses' => $orders->where('status', OrderStatus::Proses)->count(),
            'selesai' => $orders->where('status', OrderStatus::Selesai)->count(),
        ];

        $signature = [
            $orders->max(fn (Order $order): int => (int) ($order->updated_at?->timestamp ?? 0)),
            $orders->max('id') ?? 0,
            $counts['antre'],
            $counts['proses'],
            $counts['selesai'],
        ];

        return [
            'orders' => $serialized,
            'counts' => $counts,
            'server_now' => now()->toJSON(),
            'business_date' => $businessDate,
            'late_threshold_minutes' => (int) setting('late_threshold_minutes', 10),
            'etag' => '"'.md5(implode('|', $signature)).'"',
        ];
    }

    public function serialize(Order $order): array
    {
        $order->loadMissing('items:id,order_id,name_snapshot,quantity,note');

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'order_type' => $order->order_type->value,
            'order_type_label' => $order->order_type->label(),
            'table_label' => $order->table_label,
            'customer_name' => $order->customer_name,
            'note' => $order->note,
            'cancel_reason' => $order->cancel_reason,
            'queued_at' => $order->queued_at?->toJSON(),
            'started_at' => $order->started_at?->toJSON(),
            'done_at' => $order->done_at?->toJSON(),
            'items' => $order->items->map(fn ($item): array => [
                'qty' => (int) $item->quantity,
                'name' => $item->name_snapshot,
                'note' => $item->note,
            ])->values()->all(),
        ];
    }

    public function start(Order $order): Order
    {
        return $this->transition($order, OrderStatus::Antre, OrderStatus::Proses, 'started_at');
    }

    public function finish(Order $order): Order
    {
        return $this->transition($order, OrderStatus::Proses, OrderStatus::Selesai, 'done_at');
    }

    private function transition(
        Order $order,
        OrderStatus $expected,
        OrderStatus $next,
        string $timestampField,
    ): Order {
        return DB::transaction(function () use ($order, $expected, $next, $timestampField): Order {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== $expected) {
                throw new StatusConflictException($locked->status, $expected);
            }

            $locked->update([
                'status' => $next,
                $timestampField => now(),
            ]);

            return $locked;
        });
    }

    private function businessDate(): string
    {
        $rawDate = Shift::query()
            ->where('status', ShiftStatus::Open)
            ->latest('opened_at')
            ->value('business_date');

        if (! $rawDate) {
            return now()->toDateString();
        }

        return $rawDate instanceof Carbon
            ? $rawDate->toDateString()
            : Carbon::parse($rawDate)->toDateString();
    }
}
