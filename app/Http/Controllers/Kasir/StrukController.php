<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderStatus;
use App\Exceptions\ShiftNotOpenException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StrukController extends Controller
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

        if ($order->status === OrderStatus::MenungguBayar || ! $order->payment) {
            return redirect()->route('kasir.payment.show', $order)
                ->with('error', 'Order ini belum lunas.');
        }

        $isCopy = request()->boolean('copy');

        return view('kasir.struk', [
            'order' => $order->load(['items', 'payment', 'createdBy']),
            'isCopy' => $isCopy,
            'paperWidth' => setting('paper_width', '58') === '80' ? 80 : 58,
            'autoPrint' => ! $isCopy && setting('auto_print_receipt', '0') === '1',
        ]);
    }
}
