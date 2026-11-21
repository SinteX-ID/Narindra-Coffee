<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\ProductCatalog;
use App\Services\ShiftService;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ShiftService $shifts,
        private readonly ProductCatalog $catalog,
    ) {}

    public function index(): View
    {
        /** @var User $cashier */
        $cashier = auth()->user();
        $shift = $this->shifts->openShiftFor($cashier);

        if (! $shift) {
            return view('kasir.shift');
        }

        $payload = $this->catalog->kasirPayload();
        $oldCart = json_decode((string) old('cart', ''), true);

        $pendingOrders = Order::query()
            ->where('shift_id', $shift->id)
            ->where('created_by', $cashier->id)
            ->where('status', OrderStatus::MenungguBayar)
            ->with('items')
            ->latest()
            ->get();

        return view('kasir.order', [
            'shift' => $shift,
            'pendingOrders' => $pendingOrders,
            'appData' => [
                'products' => $payload['products'],
                'categories' => $payload['categories'],
                'catalogVersion' => $payload['catalog_version'],
                'menuUrl' => route('kasir.menu'),
                'storageKey' => 'kasir-cart:'.$cashier->id,
                'clientToken' => old('client_token', Str::uuid()->toString()),
                'oldCart' => is_array($oldCart) ? array_values($oldCart) : [],
                'oldOrderType' => old('order_type', 'dine_in'),
                'oldTableLabel' => old('table_label', ''),
                'oldCustomerName' => old('customer_name', ''),
                'oldNote' => old('note', ''),
            ],
        ]);
    }
}
