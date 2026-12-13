<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        // Legacy admin API aliases are normalized by the model events below.
        'number',
        'type',
        'capacity',
        'price_per_night',
        'is_active',
        'room_type_id',
        'room_number',
        'floor',
        'status',
        'housekeeping_status',
        'description',
    ];

    protected $appends = [
        'number',
        'type',
        'capacity',
        'price_per_night',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::saving(function (Room $room): void {
            if (array_key_exists('is_active', $room->attributes)) {
                $room->status = (bool) $room->attributes['is_active'] ? 'available' : 'maintenance';
                unset($room->attributes['is_active']);
            }

            if (array_key_exists('number', $room->attributes)) {
                $room->room_number = $room->attributes['number'];
                unset($room->attributes['number']);
            }

            if (!array_key_exists('floor', $room->attributes) && $room->room_number) {
                $room->floor = max(1, (int) substr((string) $room->room_number, 0, 1));
            }

            $type = $room->attributes['type'] ?? null;
            $capacity = $room->attributes['capacity'] ?? null;
            $rate = $room->attributes['price_per_night'] ?? null;

            unset($room->attributes['type'], $room->attributes['capacity'], $room->attributes['price_per_night']);

            if (!$room->room_type_id && $type) {
                $room->room_type_id = RoomType::firstOrCreate(
                    ['code' => strtoupper((string) $type)],
                    ['name' => $type, 'capacity' => $capacity ?: 1, 'base_nightly_rate' => $rate ?: 0, 'status' => 'active']
                )->id;
            }

            if ($room->exists && ($type || $capacity !== null || $rate !== null) && $room->roomType) {
                $room->roomType->update(array_filter([
                    'name' => $type,
                    'capacity' => $capacity,
                    'base_nightly_rate' => $rate,
                ], static fn ($value) => $value !== null));
            }
        });
    }

    public function getNumberAttribute(): ?string
    {
        return $this->room_number;
    }

    public function getTypeAttribute(): ?string
    {
        return $this->roomType?->name;
    }

    public function getCapacityAttribute(): ?int
    {
        return $this->roomType?->capacity;
    }

    public function getPricePerNightAttribute(): ?string
    {
        return $this->roomType?->base_nightly_rate;
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'available';
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
