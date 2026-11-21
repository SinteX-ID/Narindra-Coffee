<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderStatus;
use App\Exceptions\PaymentRejectedException;
use App\Exceptions\ShiftNotOpenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\PaymentRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly ShiftService $shifts,
        private readonly PaymentService $payments,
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

        if ($order->status !== OrderStatus::MenungguBayar) {
            if ($order->payment) {
                return redirect()->route('kasir.struk.show', $order);
            }

            return redirect()->route('kasir.index')
                ->with('error', 'Order ini tidak menunggu pembayaran.');
        }

        $denominations = collect(json_decode((string) setting('denominations', '[]'), true) ?: [])
            ->map(fn ($value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        return view('kasir.payment-placeholder', [
            'order' => $order->load('items'),
            'denominations' => $denominations,
            'storageKey' => 'kasir-cart:'.$cashier->id,
        ]);
    }

    public function store(PaymentRequest $request, Order $order): RedirectResponse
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

        try {
            $this->payments->pay(
                order: $order,
                shift: $shift,
                cashier: $cashier,
                method: $request->method(),
                amountTendered: $request->amountTendered(),
                reference: $request->input('reference'),
            );
        } catch (PaymentRejectedException $exception) {
            return redirect()->route('kasir.payment.show', $order)
                ->with('error', $exception->getMessage())
                ->withInput();
        }

        return redirect()->route('kasir.struk.show', $order)
            ->with('status', 'Pembayaran berhasil. Order masuk antrean barista.');
    }
}
