<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use Database\Factories\ShiftFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    /** @use HasFactory<ShiftFactory> */
    use HasFactory;

    protected $fillable = [
        'cashier_id',
        'business_date',
        'opened_at',
        'opening_cash',
        'closed_at',
        'expected_cash',
        'counted_cash',
        'variance',
        'variance_note',
        'status',
        'closing_token',
        'cash_sales',
        'qris_total',
        'transfer_total',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date:Y-m-d',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_cash' => 'integer',
            'expected_cash' => 'integer',
            'counted_cash' => 'integer',
            'variance' => 'integer',
            'cash_sales' => 'integer',
            'qris_total' => 'integer',
            'transfer_total' => 'integer',
            'status' => ShiftStatus::class,
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function denominations(): HasMany
    {
        return $this->hasMany(ShiftDenomination::class);
    }
}
