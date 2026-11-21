<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\PaymentRejectedException;
use App\Models\Order;
use App\Models\OrderCounter;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Proses pembayaran dalam satu transaksi. Total dihitung ulang dari
     * order_items, kembalian dihitung server, dan nomor order diambil dari
     * counter harian dengan row lock.
     */
    public function pay(
        Order $order,
        Shift $shift,
        User $cashier,
        PaymentMethod $method,
        int $amountTendered,
        ?string $reference,
    ): Payment {
        return DB::transaction(function () use ($order, $shift, $cashier, $method, $amountTendered, $reference): Payment {
            /** @var Order $order */
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            abort_unless(
                $order->shift_id === $shift->id && $order->created_by === $cashier->id,
                403,
                'Order ini bukan milik shift kasir yang sedang aktif.',
            );

            $existing = Payment::query()->where('order_id', $order->id)->first();

            if ($existing) {
                return $existing;
            }

            if ($order->status !== OrderStatus::MenungguBayar) {
                throw new PaymentRejectedException('Order ini tidak menunggu pembayaran.');
            }

            $amountDue = (int) OrderItem::query()->where('order_id', $order->id)->sum('line_total');

            if ($amountDue <= 0) {
                throw new PaymentRejectedException('Total order tidak valid.');
            }

            if ($method === PaymentMethod::Tunai) {
                if ($amountTendered < $amountDue) {
                    throw new PaymentRejectedException('Uang diterima kurang dari total order.');
                }

                $tendered = $amountTendered;
                $change = $amountTendered - $amountDue;
                $reference = null;
            } else {
                $tendered = $amountDue;
                $change = 0;
                $reference = $reference !== null && trim($reference) !== '' ? trim($reference) : null;
            }

            $counter = $this->counter($order->business_date->toDateString());
            $nextNumber = (int) $counter->last_no + 1;
            $counter->update(['last_no' => $nextNumber]);

            $now = now();

            $order->update([
                'subtotal' => $amountDue,
                'total' => $amountDue,
                'order_no' => sprintf('%04d', $nextNumber),
                'status' => OrderStatus::Antre,
                'paid_at' => $now,
                'queued_at' => $now,
            ]);

            /** @var Payment $payment */
            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'method' => $method,
                'amount_due' => $amountDue,
                'amount_tendered' => $tendered,
                'change_amount' => $change,
                'reference' => $reference,
                'received_by' => $cashier->id,
                'paid_at' => $now,
            ]);

            return $payment->load('order');
        });
    }

    private function counter(string $businessDate): OrderCounter
    {
        /** @var OrderCounter|null $counter */
        $counter = OrderCounter::query()
            ->whereDate('business_date', $businessDate)
            ->lockForUpdate()
            ->first();

        if ($counter) {
            return $counter;
        }

        try {
            return OrderCounter::query()->create([
                'business_date' => $businessDate,
                'last_no' => 0,
            ]);
        } catch (QueryException $exception) {
            if (! str_contains(strtolower($exception->getMessage()), 'order_counters')) {
                throw $exception;
            }

            /** @var OrderCounter $counter */
            $counter = OrderCounter::query()
                ->whereDate('business_date', $businessDate)
                ->lockForUpdate()
                ->firstOrFail();

            return $counter;
        }
    }
}
