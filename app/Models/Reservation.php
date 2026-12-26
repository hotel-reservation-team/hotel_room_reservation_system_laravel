<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_code',
        'room_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'check_in_date',
        'check_out_date',
        'checked_in_at',
        'checked_out_at',
        'adults',
        'children',
        'special_requests',
        'total_price',
        'status',
        'deposit_amount',
        'deposit_due',
        'remaining_amount',
        'payment_status',
    ];

    protected $casts = [
        'check_in_date' => 'date:Y-m-d',
        'check_out_date' => 'date:Y-m-d',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'adults' => 'integer',
        'children' => 'integer',
        'total_price' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'deposit_due' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)
            ->latest('paid_at')
            ->latest('id');
    }
}
