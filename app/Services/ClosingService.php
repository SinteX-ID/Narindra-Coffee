<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShiftStatus;
use App\Exceptions\ClosingException;
use App\Models\Order;
use App\Models\Shift;
use App\Models\ShiftDenomination;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClosingService
{
    public function __construct(private readonly AuditService $audit) {}

    public function preview(Shift $shift): array
    {
        $cashSales = $this->salesTotal($shift, PaymentMethod::Tunai);
        $qrisTotal = $this->salesTotal($shift, PaymentMethod::Qris);
        $transferTotal = $this->salesTotal($shift, PaymentMethod::Transfer);

        $pendingCount = Order::query()
            ->where('shift_id', $shift->id)
            ->where('status', OrderStatus::MenungguBayar)
            ->count();

        $inProgressCount = Order::query()
            ->where('shift_id', $shift->id)
            ->whereIn('status', [OrderStatus::Antre, OrderStatus::Proses])
            ->count();

        return [
            'opening_cash' => (int) $shift->opening_cash,
            'cash_sales' => $cashSales,
            'qris_total' => $qrisTotal,
            'transfer_total' => $transferTotal,
            'expected_cash' => (int) $shift->opening_cash + $cashSales,
            'pending_count' => $pendingCount,
            'in_progress_count' => $inProgressCount,
            'denominations' => $this->configuredDenominations(),
            'can_close' => $pendingCount === 0,
        ];
    }

    public function close(
        Shift $shift,
        User $cashier,
        string $clientToken,
        array $denominations,
        ?string $varianceNote,
        bool $confirmInProgress,
    ): array {
        return DB::transaction(function () use ($shift, $cashier, $clientToken, $denominations, $varianceNote, $confirmInProgress): array {
            /** @var Shift $shift */
            $shift = Shift::query()->whereKey($shift->id)->lockForUpdate()->firstOrFail();

            abort_unless($shift->cashier_id === $cashier->id, 403, 'Shift ini bukan milik kasir yang sedang aktif.');

            if ($shift->status === ShiftStatus::Closed) {
                if ($shift->closing_token === $clientToken) {
                    return $this->summary($shift);
                }

                throw new ClosingException('Shift ini sudah ditutup.');
            }

            $preview = $this->preview($shift);

            if ($preview['pending_count'] > 0) {
                throw new ClosingException('Masih ada order menunggu bayar. Selesaikan atau batalkan terlebih dahulu.');
            }

            if ($preview['in_progress_count'] > 0 && ! $confirmInProgress) {
                throw new ClosingException('Masih ada order antre atau proses. Konfirmasi untuk tetap menutup shift.');
            }

            $counted = 0;

            foreach ($denominations as $row) {
                $counted += (int) $row['denomination'] * (int) $row['quantity'];
            }

            $variance = $counted - $preview['expected_cash'];
            $note = $varianceNote !== null ? trim($varianceNote) : '';

            if ($variance !== 0 && $note === '') {
                throw new ClosingException('Catatan selisih wajib diisi karena uang fisik tidak sama dengan total seharusnya.');
            }

            $now = now();

            $shift->update([
                'closing_token' => $clientToken,
                'cash_sales' => $preview['cash_sales'],
                'qris_total' => $preview['qris_total'],
                'transfer_total' => $preview['transfer_total'],
                'expected_cash' => $preview['expected_cash'],
                'counted_cash' => $counted,
                'variance' => $variance,
                'variance_note' => $note !== '' ? $note : null,
                'closed_at' => $now,
                'status' => ShiftStatus::Closed,
            ]);

            ShiftDenomination::query()->where('shift_id', $shift->id)->delete();

            foreach ($denominations as $row) {
                ShiftDenomination::query()->create([
                    'shift_id' => $shift->id,
                    'denomination' => (int) $row['denomination'],
                    'quantity' => (int) $row['quantity'],
                ]);
            }

            $this->audit->log(
                action: 'shift_closed',
                user: $cashier,
                entityType: 'shift',
                entityId: $shift->id,
                meta: [
                    'expected_cash' => $preview['expected_cash'],
                    'counted_cash' => $counted,
                    'variance' => $variance,
                    'variance_note' => $note !== '' ? $note : null,
                    'cash_sales' => $preview['cash_sales'],
                    'qris_total' => $preview['qris_total'],
                    'transfer_total' => $preview['transfer_total'],
                ],
                ip: request()->ip(),
            );

            if ($variance !== 0) {
                $this->audit->log(
                    action: 'cash_variance',
                    user: $cashier,
                    entityType: 'shift',
                    entityId: $shift->id,
                    meta: [
                        'variance' => $variance,
                        'variance_note' => $note,
                    ],
                    ip: request()->ip(),
                );
            }

            return $this->summary($shift->fresh());
        });
    }

    public function summary(Shift $shift): array
    {
        $shift->loadMissing('denominations', 'cashier');
        $variance = (int) $shift->variance;

        return [
            'shift' => $shift,
            'cash_sales' => $shift->cash_sales !== null ? (int) $shift->cash_sales : $this->salesTotal($shift, PaymentMethod::Tunai),
            'qris_total' => $shift->qris_total !== null ? (int) $shift->qris_total : $this->salesTotal($shift, PaymentMethod::Qris),
            'transfer_total' => $shift->transfer_total !== null ? (int) $shift->transfer_total : $this->salesTotal($shift, PaymentMethod::Transfer),
            'expected_cash' => (int) $shift->expected_cash,
            'counted_cash' => (int) $shift->counted_cash,
            'variance' => $variance,
            'variance_label' => $variance === 0 ? 'Sesuai' : ($variance > 0 ? 'Lebih' : 'Kurang'),
            'variance_note' => $shift->variance_note,
            'closed_at' => $shift->closed_at,
            'denominations' => $shift->denominations
                ->sortByDesc('denomination')
                ->map(fn (ShiftDenomination $row): array => [
                    'denomination' => (int) $row->denomination,
                    'quantity' => (int) $row->quantity,
                    'subtotal' => (int) $row->denomination * (int) $row->quantity,
                ])
                ->values()
                ->all(),
        ];
    }

    private function salesTotal(Shift $shift, PaymentMethod $method): int
    {
        return (int) DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.shift_id', $shift->id)
            ->where('orders.status', '!=', OrderStatus::Dibatalkan->value)
            ->where('payments.method', $method->value)
            ->sum('payments.amount_due');
    }

    /**
     * @return array<int, int>
     */
    private function configuredDenominations(): array
    {
        return collect(json_decode((string) setting('denominations', '[]'), true) ?: [])
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->unique()
            ->sortByDesc(fn (int $value): int => $value)
            ->values()
            ->all();
    }
}
