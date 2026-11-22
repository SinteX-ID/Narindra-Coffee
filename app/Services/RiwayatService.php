<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Exceptions\OrderRejectedException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RiwayatService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, string|null>  $filters
     */
    public function orders(array $filters, User $user, int $page = 1): LengthAwarePaginator
    {
        return Order::query()
            ->with(['payment', 'createdBy:id,name,role', 'shift:id,business_date,status'])
            ->when($user->role === Role::Kasir, fn ($query) => $query->where('created_by', $user->id))
            ->when($filters['start'] ?? null, fn ($query, string $start) => $query
                ->where('business_date', '>=', $start))
            ->when($filters['end'] ?? null, fn ($query, string $end) => $query
                ->where('business_date', '<=', $end))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['method'] ?? null, fn ($query, string $method) => $query
                ->whereHas('payment', fn ($paymentQuery) => $paymentQuery->where('method', $method)))
            ->when($user->role !== Role::Kasir && ($filters['cashier'] ?? null), fn ($query, string $cashier) => $query
                ->where('created_by', (int) $cashier))
            ->when($filters['q'] ?? null, function ($query, string $term): void {
                $term = '%'.addcslashes($term, '%_\\').'%';

                $query->where(function ($search) use ($term): void {
                    $search->where('order_no', 'like', $term)
                        ->orWhere('table_label', 'like', $term)
                        ->orWhere('customer_name', 'like', $term);
                });
            })
            ->orderByDesc('business_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Order $order, User $user): array
    {
        $this->authorizeView($order, $user);

        $order->load([
            'items',
            'payment',
            'createdBy:id,name,role',
            'cancelledBy:id,name',
            'shift:id,cashier_id,status,business_date',
        ]);

        $isKasir = $user->role === Role::Kasir;
        $shiftOpen = $order->shift?->status === ShiftStatus::Open;

        return [
            'order' => $order,
            'timeline' => $this->timeline($order),
            'canCancelPending' => $isKasir
                && $order->status === OrderStatus::MenungguBayar
                && $order->created_by === $user->id
                && $shiftOpen,
            'canCancelPaid' => in_array($user->role, [Role::Owner, Role::Admin], true)
                && in_array($order->status, [OrderStatus::Antre, OrderStatus::Proses, OrderStatus::Selesai], true)
                && $shiftOpen,
            'canReprint' => $order->payment !== null
                && $order->status !== OrderStatus::MenungguBayar
                && (! $isKasir || $order->created_by === $user->id),
        ];
    }

    public function cancelPaid(Order $order, User $actor, string $reason): Order
    {
        abort_unless(
            in_array($actor->role, [Role::Owner, Role::Admin], true),
            403,
            'Hanya owner atau admin yang boleh membatalkan order lunas.',
        );

        return DB::transaction(function () use ($order, $actor, $reason): Order {
            /** @var Order $order */
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            abort_unless(
                in_array($actor->role, [Role::Owner, Role::Admin], true),
                403,
                'Hanya owner atau admin yang boleh membatalkan order lunas.',
            );

            if (! in_array($order->status, [OrderStatus::Antre, OrderStatus::Proses, OrderStatus::Selesai], true)) {
                throw new OrderRejectedException('Hanya order lunas yang bisa dibatalkan lewat halaman ini.');
            }

            $shift = $order->shift()->lockForUpdate()->firstOrFail();

            if ($shift->status === ShiftStatus::Closed) {
                throw new OrderRejectedException('Order pada shift yang sudah ditutup tidak bisa dibatalkan.');
            }

            $oldStatus = $order->status->value;

            $order->update([
                'status' => OrderStatus::Dibatalkan,
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancel_reason' => $reason,
            ]);

            $this->audit->log(
                action: AuditAction::OrderCancelled->value,
                user: $actor,
                entityType: 'order',
                entityId: $order->id,
                meta: [
                    'old' => ['status' => $oldStatus],
                    'new' => ['status' => OrderStatus::Dibatalkan->value],
                    'reason' => $reason,
                    'scope' => 'paid',
                ],
            );

            return $order;
        });
    }

    public function authorizeView(Order $order, User $user): void
    {
        if ($user->role === Role::Kasir) {
            abort_unless(
                $order->created_by === $user->id,
                403,
                'Order ini bukan milik kasir yang sedang login.',
            );

            return;
        }

        abort_unless(
            in_array($user->role, [Role::Owner, Role::Admin], true),
            403,
            'Role ini tidak memiliki akses riwayat.',
        );
    }

    /**
     * @return array<int, array{label: string, time: Carbon|null, icon: string}>
     */
    private function timeline(Order $order): array
    {
        $events = [
            ['label' => 'Order dibuat', 'time' => $order->created_at, 'icon' => '+'],
        ];

        if ($order->paid_at) {
            $events[] = ['label' => 'Pembayaran diterima', 'time' => $order->paid_at, 'icon' => 'RP'];
        }

        if ($order->queued_at) {
            $events[] = ['label' => 'Masuk antrean barista', 'time' => $order->queued_at, 'icon' => '[]'];
        }

        if ($order->started_at) {
            $events[] = ['label' => 'Mulai diproses', 'time' => $order->started_at, 'icon' => '>>'];
        }

        if ($order->done_at) {
            $events[] = ['label' => 'Selesai dibuat', 'time' => $order->done_at, 'icon' => 'OK'];
        }

        if ($order->cancelled_at) {
            $events[] = ['label' => 'Dibatalkan', 'time' => $order->cancelled_at, 'icon' => 'XX'];
        }

        return $events;
    }
}
