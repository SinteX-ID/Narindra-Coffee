<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderType;
use App\Exceptions\OrderRejectedException;
use App\Exceptions\ShiftNotOpenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\OrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly ShiftService $shifts,
        private readonly OrderService $orders,
    ) {}

    public function store(OrderRequest $request): RedirectResponse
    {
        /** @var User $cashier */
        $cashier = auth()->user();

        try {
            $shift = $this->shifts->requireOpenShift($cashier);
        } catch (ShiftNotOpenException $exception) {
            return redirect()->route('kasir.index')
                ->with('error', $exception->getMessage())
                ->withInput();
        }

        try {
            $order = $this->orders->create(
                items: $request->items(),
                attributes: [
                    'client_token' => $request->input('client_token'),
                    'order_type' => $request->enum('order_type', OrderType::class),
                    'table_label' => $request->input('table_label'),
                    'customer_name' => $request->input('customer_name'),
                    'note' => $request->input('note'),
                ],
                shift: $shift,
                cashier: $cashier,
            );
        } catch (OrderRejectedException $exception) {
            return redirect()->route('kasir.index')
                ->with('error', $exception->getMessage())
                ->withInput();
        }

        return redirect()->route('kasir.payment.show', $order)
            ->with('status', 'Order dibuat. Lanjutkan ke pembayaran.');
    }

    public function cancel(Order $order): RedirectResponse
    {
        /** @var User $cashier */
        $cashier = auth()->user();

        try {
            $shift = $this->shifts->requireOpenShift($cashier);
            $this->orders->cancel($order, $shift, $cashier);
        } catch (ShiftNotOpenException|OrderRejectedException $exception) {
            return redirect()->route('kasir.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('kasir.index')
            ->with('status', 'Order berhasil dibatalkan.');
    }
}
