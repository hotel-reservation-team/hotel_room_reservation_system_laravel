<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $standard = RoomType::where('code', 'STQ')->first();
        $deluxe = RoomType::where('code', 'DLK')->first();
        $family = RoomType::where('code', 'FAM')->first();
        if (!$standard || !$deluxe || !$family) {
            throw new \Exception(
                'Required Room Types not found. Run RoomTypeSeeder first.'
            );
        }
        Room::updateOrCreate(
            ['room_number' => '101'],
            [
                'room_type_id' => $standard->id,
                'floor' => 1,
                'status' => 'available',
                'housekeeping_status' => 'ready',
                'description' => 'Standard queen room on level 1.',
            ]
        );

        Room::updateOrCreate(
            ['room_number' => '102'],
            [
                'room_type_id' => $standard->id,
                'floor' => 1,
                'status' => 'available',
                'housekeeping_status' => 'ready',
                'description' => 'Standard queen room on level 1.',
            ]
        );

        Room::updateOrCreate(
            ['room_number' => '203'],
            [
                'room_type_id' => $deluxe->id,
                'floor' => 2,
                'status' => 'available',
                'housekeeping_status' => 'ready',
                'description' => 'Quiet king room overlooking the courtyard, close to the east staircase.',
            ]
        );

        Room::updateOrCreate(
            ['room_number' => '204'],
            [
                'room_type_id' => $deluxe->id,
                'floor' => 2,
                'status' => 'occupied',
                'housekeeping_status' => 'ready',
                'description' => 'Deluxe king room on level 2.',
            ]
        );

        Room::updateOrCreate(
            ['room_number' => '301'],
            [
                'room_type_id' => $family->id,
                'floor' => 3,
                'status' => 'available',
                'housekeeping_status' => 'ready',
                'description' => 'Family suite on level 3.',
            ]
        );
    }
}
