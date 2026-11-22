<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Exceptions\OrderRejectedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Riwayat\CancelOrderRequest;
use App\Http\Requests\Riwayat\RiwayatFilterRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\RiwayatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function __construct(private readonly RiwayatService $riwayat) {}

    public function index(RiwayatFilterRequest $request): View
    {
        /** @var User $user */
        $user = auth()->user();
        $filters = $request->filters();

        return view('riwayat.index', [
            'orders' => $this->riwayat->orders($filters, $user, max(1, (int) $request->input('page', 1))),
            'filters' => $filters,
            'statuses' => OrderStatus::cases(),
            'methods' => PaymentMethod::cases(),
            'cashiers' => $user->role === Role::Kasir
                ? collect()
                : User::query()
                    ->whereIn('role', array_map(fn (Role $role): string => $role->value, [Role::Kasir, Role::Owner, Role::Admin]))
                    ->orderBy('name')
                    ->get(['id', 'name', 'role']),
        ]);
    }

    public function show(Order $order): View
    {
        /** @var User $user */
        $user = auth()->user();

        return view('riwayat.show', array_merge(
            $this->riwayat->detail($order, $user),
            ['query' => request()->query()],
        ));
    }

    public function cancel(Order $order, CancelOrderRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = auth()->user();

        try {
            $this->riwayat->cancelPaid($order, $actor, $request->reason());
        } catch (OrderRejectedException $exception) {
            return redirect()->route('kasir.riwayat.show', $order)
                ->with('error', $exception->getMessage())
                ->withInput();
        }

        return redirect()->route('kasir.riwayat.show', $order)
            ->with('status', 'Order berhasil dibatalkan.');
    }
}
