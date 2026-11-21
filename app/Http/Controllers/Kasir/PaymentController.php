<?php

namespace App\Http\Controllers\Kasir;

use App\Exceptions\ShiftNotOpenException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly ShiftService $shifts) {}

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

        return view('kasir.payment-placeholder', [
            'order' => $order->load('items'),
            'storageKey' => 'kasir-cart:'.$cashier->id,
        ]);
    }
}
