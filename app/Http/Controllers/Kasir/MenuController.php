<?php

namespace App\Http\Controllers\Kasir;

use App\Exceptions\ShiftNotOpenException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ProductCatalog;
use App\Services\ShiftService;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    public function __construct(
        private readonly ShiftService $shifts,
        private readonly ProductCatalog $catalog,
    ) {}

    public function index(): JsonResponse
    {
        /** @var User $cashier */
        $cashier = auth()->user();

        try {
            $this->shifts->requireOpenShift($cashier);
        } catch (ShiftNotOpenException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        }

        return response()->json($this->catalog->kasirPayload());
    }
}
