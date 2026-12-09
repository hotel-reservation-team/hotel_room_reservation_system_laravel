<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomAvailabilityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_only_rooms_without_overlapping_active_reservations(): void
    {
        $available = Room::create(['number' => '101', 'type' => 'standard', 'capacity' => 2, 'price_per_night' => 80]);
        $reserved = Room::create(['number' => '102', 'type' => 'standard', 'capacity' => 2, 'price_per_night' => 80]);
        $cancelled = Room::create(['number' => '103', 'type' => 'suite', 'capacity' => 4, 'price_per_night' => 150]);

        Reservation::create(['room_id' => $reserved->id, 'check_in_date' => '2030-06-12', 'check_out_date' => '2030-06-15', 'status' => 'confirmed']);
        Reservation::create(['room_id' => $cancelled->id, 'check_in_date' => '2030-06-12', 'check_out_date' => '2030-06-15', 'status' => 'cancelled']);

        $this->getJson('/api/rooms/availability?check_in_date=2030-06-10&check_out_date=2030-06-13')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.count', 2)
            ->assertJsonFragment(['id' => $available->id])
            ->assertJsonFragment(['id' => $cancelled->id])
            ->assertJsonMissing(['id' => $reserved->id]);
    }

    public function test_a_checkout_on_another_guests_checkin_day_is_available(): void
    {
        $room = Room::create(['number' => '201', 'type' => 'standard', 'capacity' => 2, 'price_per_night' => 80]);
        Reservation::create(['room_id' => $room->id, 'check_in_date' => '2030-06-10', 'check_out_date' => '2030-06-12', 'status' => 'pending']);

        $this->getJson('/api/rooms/availability?check_in_date=2030-06-12&check_out_date=2030-06-15')
            ->assertOk()
            ->assertJsonPath('meta.count', 1);
    }

    public function test_it_filters_by_guest_capacity_and_room_type(): void
    {
        Room::create(['number' => '301', 'type' => 'standard', 'capacity' => 2, 'price_per_night' => 80]);
        $suite = Room::create(['number' => '302', 'type' => 'suite', 'capacity' => 4, 'price_per_night' => 150]);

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
