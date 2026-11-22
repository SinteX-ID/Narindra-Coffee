<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\AuditAction;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Exceptions\ShiftNotOpenException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StrukController extends Controller
{
    public function __construct(
        private readonly ShiftService $shifts,
        private readonly AuditService $audit,
    ) {}

    public function show(Order $order): View|RedirectResponse
    {
        /** @var User $cashier */
        $cashier = auth()->user();

        try {
            $shift = $this->shifts->requireOpenShift($cashier);
        } catch (ShiftNotOpenException $exception) {
            return redirect()->route('kasir.index')
                ->with('error', $exception->getMessage());
        }

        abort_unless(
            $order->shift_id === $shift->id && $order->created_by === $cashier->id,
            403,
            'Order ini bukan milik shift kasir yang sedang aktif.',
        );

        if ($this->isUnpaid($order)) {
            return redirect()->route('kasir.payment.show', $order)
                ->with('error', 'Order ini belum lunas.');
        }

        $isCopy = request()->boolean('copy');

        if ($isCopy) {
            $this->logReprint($order, $cashier);
        }

        return $this->render(
            $order,
            $isCopy,
            ! $isCopy && setting('auto_print_receipt', '0') === '1',
            ! $isCopy ? 'kasir-cart:'.$cashier->id : null,
        );
    }

    public function reprint(Order $order): View|RedirectResponse
    {
        /** @var User $actor */
        $actor = auth()->user();

        abort_unless(
            in_array($actor->role, [Role::Kasir, Role::Owner, Role::Admin], true),
            403,
            'Role ini tidak boleh mencetak ulang struk.',
        );

        if ($actor->role === Role::Kasir) {
            abort_unless(
                $order->created_by === $actor->id,
                403,
                'Order ini bukan milik kasir yang sedang login.',
            );
        }

        if ($this->isUnpaid($order)) {
            return redirect()->route('riwayat.show', $order)
                ->with('error', 'Order ini belum lunas.');
        }

        $this->logReprint($order, $actor);

        return $this->render($order, true, false);
    }

    private function isUnpaid(Order $order): bool
    {
        return $order->status === OrderStatus::MenungguBayar || $order->payment === null;
    }

    private function logReprint(Order $order, User $actor): void
    {
        $this->audit->log(
            action: AuditAction::ReceiptReprinted->value,
            user: $actor,
            entityType: 'order',
            entityId: $order->id,
            meta: [
                'order_no' => $order->order_no,
                'label' => 'SALINAN',
            ],
            ip: request()->ip(),
        );
    }

    private function render(Order $order, bool $isCopy, bool $autoPrint, ?string $cartStorageKey = null): View
    {
        return view('kasir.struk', [
            'order' => $order->load(['items', 'payment', 'createdBy']),
            'isCopy' => $isCopy,
            'paperWidth' => setting('paper_width', '58') === '80' ? 80 : 58,
            'autoPrint' => $autoPrint,
            'cartStorageKey' => $cartStorageKey,
        ]);
    }
}
