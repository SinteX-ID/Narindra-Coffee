<?php

namespace App\Http\Controllers\Kasir;

use App\Exceptions\ShiftAlreadyOpenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\ShiftRequest;
use App\Models\User;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;

class ShiftController extends Controller
{
    public function __construct(private readonly ShiftService $shifts) {}

    public function store(ShiftRequest $request): RedirectResponse
    {
        /** @var User $cashier */
        $cashier = auth()->user();

        try {
            $this->shifts->open($cashier, $request->integer('opening_cash'));
        } catch (ShiftAlreadyOpenException $exception) {
            return redirect()->route('kasir.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('kasir.index')
            ->with('status', 'Shift berhasil dibuka. Selamat bekerja!');
    }
}
