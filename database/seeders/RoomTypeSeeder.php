<?php

namespace Database\Seeders;

use App\Models\RoomType;
use Illuminate\Database\Seeder;

class RoomTypeSeeder extends Seeder
{
    public function run(): void
    {
        RoomType::updateOrCreate(
            ['code' => 'STQ'],
            [
                'name' => 'Standard Queen',
                'capacity' => 2,
                'base_nightly_rate' => 80.00,
                'description' => 'Comfortable standard queen room.',
                'facilities' => [
                    'Queen bed',
                    'Wi-Fi',
                    'Air conditioning'
                ],
                'image' => null,
                'status' => 'active',
            ]
        );

        RoomType::updateOrCreate(
            ['code' => 'DLK'],
            [
                'name' => 'Deluxe King',
                'capacity' => 2,
                'base_nightly_rate' => 120.00,
                'description' => 'A courtyard-facing king room with a quiet work nook.',
                'facilities' => [
                    'King bed',
                    'Wi-Fi',
                    'Work desk',
                    'Walk-in shower'
                ],
                'image' => null,
                'status' => 'active',
            ]
        );

        RoomType::updateOrCreate(
            ['code' => 'FAM'],
            [
                'name' => 'Family Suite',
                'capacity' => 4,
                'base_nightly_rate' => 200.00,
                'description' => 'Spacious room suitable for families.',
                'facilities' => [
                    'Two beds',
                    'Wi-Fi',
                    'Air conditioning',
                    'Private bathroom'
                ],
                'image' => null,
                'status' => 'active',
            ]
        );
    }
}
