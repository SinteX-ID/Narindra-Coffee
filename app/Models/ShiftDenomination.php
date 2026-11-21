<?php

namespace App\Models;

use Database\Factories\ShiftDenominationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftDenomination extends Model
{
    /** @use HasFactory<ShiftDenominationFactory> */
    use HasFactory;

    protected $fillable = ['shift_id', 'denomination', 'quantity'];

    protected function casts(): array
    {
        return [
            'denomination' => 'integer',
            'quantity' => 'integer',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
