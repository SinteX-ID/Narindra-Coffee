<?php

namespace App\Services;

use App\Enums\ShiftStatus;
use App\Exceptions\ShiftAlreadyOpenException;
use App\Exceptions\ShiftNotOpenException;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function openShiftFor(User $cashier): ?Shift
    {
        return Shift::query()
            ->where('cashier_id', $cashier->id)
            ->where('status', ShiftStatus::Open)
            ->latest('opened_at')
            ->first();
    }

    public function requireOpenShift(User $cashier): Shift
    {
        $shift = $this->openShiftFor($cashier);

        if (! $shift) {
            throw new ShiftNotOpenException;
        }

        return $shift;
    }

    public function open(User $cashier, int $openingCash): Shift
    {
        return DB::transaction(function () use ($cashier, $openingCash): Shift {
            $existing = Shift::query()
                ->where('cashier_id', $cashier->id)
                ->where('status', ShiftStatus::Open)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new ShiftAlreadyOpenException;
            }

            return Shift::query()->create([
                'cashier_id' => $cashier->id,
                'business_date' => now()->toDateString(),
                'opened_at' => now(),
                'opening_cash' => $openingCash,
                'status' => ShiftStatus::Open,
            ]);
        });
    }
}
