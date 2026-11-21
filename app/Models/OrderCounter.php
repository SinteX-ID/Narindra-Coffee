<?php

namespace App\Models;

use Database\Factories\OrderCounterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderCounter extends Model
{
    /** @use HasFactory<OrderCounterFactory> */
    use HasFactory;

    protected $fillable = ['business_date', 'last_no'];

    protected function casts(): array
    {
        return [
            'business_date' => 'date:Y-m-d',
            'last_no' => 'integer',
        ];
    }
}
