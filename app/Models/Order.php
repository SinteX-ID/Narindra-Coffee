<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'shift_id',
        'business_date',
        'order_no',
        'order_type',
        'table_label',
        'customer_name',
        'note',
        'status',
        'subtotal',
        'total',
        'created_by',
        'paid_at',
        'queued_at',
        'started_at',
        'done_at',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'client_token',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date:Y-m-d',
            'order_type' => OrderType::class,
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
            'queued_at' => 'datetime',
            'started_at' => 'datetime',
            'done_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
