<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'capacity',
        'base_nightly_rate',
        'description',
        'facilities',

        // Cloudinary image fields
        'image_url',
        'image_public_id',

        // Old local image field (keep for existing data)
        'image',

        'status',
    ];

    protected $casts = [
        'facilities' => 'array',
        'base_nightly_rate' => 'decimal:2',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
