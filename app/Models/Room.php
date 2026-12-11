<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
<<<<<<< HEAD
use Illuminate\Database\Eloquent\Relations\HasMany;
=======
use Illuminate\Database\Eloquent\Relations\BelongsTo;
>>>>>>> origin/feature/room-database

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
<<<<<<< HEAD
        'number',
        'type',
        'capacity',
        'price_per_night',
        'is_active',
    ];

    protected $casts = [
        'price_per_night' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
=======
        'room_type_id',
        'room_number',
        'floor',
        'status',
        'housekeeping_status',
        'description',
    ];

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
>>>>>>> origin/feature/room-database
    }
}
