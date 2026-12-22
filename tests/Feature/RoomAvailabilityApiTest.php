<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomAvailabilityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_only_rooms_without_overlapping_active_reservations(): void
    {
        $standard = RoomType::create(['name' => 'Standard', 'code' => 'STD', 'capacity' => 2, 'base_nightly_rate' => 80, 'status' => 'active']);
        $suite = RoomType::create(['name' => 'Suite', 'code' => 'STE', 'capacity' => 4, 'base_nightly_rate' => 150, 'status' => 'active']);
        $available = Room::create(['room_type_id' => $standard->id, 'room_number' => '101', 'floor' => 1]);
        $reserved = Room::create(['room_type_id' => $standard->id, 'room_number' => '102', 'floor' => 1]);
        $cancelled = Room::create(['room_type_id' => $suite->id, 'room_number' => '103', 'floor' => 1]);

        Reservation::create(['room_id' => $reserved->id, 'check_in_date' => '2030-06-12', 'check_out_date' => '2030-06-15', 'status' => 'confirmed']);
        Reservation::create(['room_id' => $cancelled->id, 'check_in_date' => '2030-06-12', 'check_out_date' => '2030-06-15', 'status' => 'cancelled']);

        $response = $this->getJson('/api/rooms/availability?check_in_date=2030-06-10&check_out_date=2030-06-13')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('data.0.id', $available->id)
            ->assertJsonPath('data.1.id', $cancelled->id);

        $this->assertNotContains(
            $reserved->id,
            collect($response->json('data'))->pluck('id')->all()
        );
    }

    public function test_a_checkout_on_another_guests_checkin_day_is_available(): void
    {
        $type = RoomType::create(['name' => 'Standard', 'code' => 'STD', 'capacity' => 2, 'base_nightly_rate' => 80, 'status' => 'active']);
        $room = Room::create(['room_type_id' => $type->id, 'room_number' => '201', 'floor' => 2]);
        Reservation::create(['room_id' => $room->id, 'check_in_date' => '2030-06-10', 'check_out_date' => '2030-06-12', 'status' => 'pending']);

        $this->getJson('/api/rooms/availability?check_in_date=2030-06-12&check_out_date=2030-06-15')
            ->assertOk()
            ->assertJsonPath('meta.count', 1);
    }

    public function test_checked_in_reservations_block_room_availability(): void
    {
        $type = RoomType::create(['name' => 'Standard', 'code' => 'CHK', 'capacity' => 2, 'base_nightly_rate' => 80, 'status' => 'active']);
        $room = Room::create(['room_type_id' => $type->id, 'room_number' => '202', 'floor' => 2]);
        Reservation::create([
            'room_id' => $room->id,
            'check_in_date' => '2030-06-10',
            'check_out_date' => '2030-06-12',
            'status' => 'checked_in',
        ]);

        $this->getJson('/api/rooms/availability?check_in_date=2030-06-10&check_out_date=2030-06-12')
            ->assertOk()
            ->assertJsonPath('meta.count', 0);
    }

    public function test_it_filters_by_guest_capacity_and_room_type(): void
    {
        $standard = RoomType::create(['name' => 'Standard', 'code' => 'STD', 'capacity' => 2, 'base_nightly_rate' => 80, 'status' => 'active']);
        $suiteType = RoomType::create(['name' => 'Suite', 'code' => 'STE', 'capacity' => 4, 'base_nightly_rate' => 150, 'status' => 'active']);
        Room::create(['room_type_id' => $standard->id, 'room_number' => '301', 'floor' => 3]);
        $suite = Room::create(['room_type_id' => $suiteType->id, 'room_number' => '302', 'floor' => 3]);

        $this->getJson('/api/rooms/availability?check_in_date=2030-06-10&check_out_date=2030-06-12&guests=3&room_type=suite')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $suite->id);
    }

    public function test_it_validates_required_dates_and_date_order(): void
    {
        $this->getJson('/api/rooms/availability?check_in_date=2030-06-12&check_out_date=2030-06-12&guests=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['check_out_date', 'guests']);
    }
}
