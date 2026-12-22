<?php

namespace Tests\Feature\Admin;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationManagementApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function room(): Room
    {
        $roomType = RoomType::create([
            'name' => 'Standard',
            'code' => 'STD-'.fake()->unique()->numberBetween(100, 999),
            'capacity' => 2,
            'base_nightly_rate' => 80,
            'status' => 'active',
        ]);

        return Room::create([
            'room_type_id' => $roomType->id,
            'room_number' => '10'.fake()->unique()->numberBetween(1, 9),
            'floor' => 1,
            'status' => 'available',
            'housekeeping_status' => 'ready',
        ]);
    }

    private function payload(int $roomId, array $overrides = []): array
    {
        return array_merge([
            'room_id' => $roomId,
            'guest_name' => 'Dara Guest',
            'guest_email' => 'dara@example.com',
            'guest_phone' => '012345678',
            'check_in_date' => '2030-06-10',
            'check_out_date' => '2030-06-12',
            'adults' => 2,
            'children' => 0,
            'special_requests' => 'Late check-in',
            'total_price' => 160,
            'status' => 'pending',
        ], $overrides);
    }

    public function test_an_admin_can_create_view_update_and_delete_a_reservation(): void
    {
        $admin = $this->admin();
        $room = $this->room();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/reservations', $this->payload($room->id))
            ->assertCreated()
            ->assertJsonPath('data.guest_name', 'Dara Guest')
            ->assertJsonPath('data.room_id', $room->id);

        $reservationId = $created->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/reservations')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $reservationId);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/reservations/{$reservationId}")
            ->assertOk()
            ->assertJsonPath('data.id', $reservationId);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/reservations/{$reservationId}", [
                'guest_name' => 'Updated Guest',
            ])
            ->assertOk()
            ->assertJsonPath('data.guest_name', 'Updated Guest');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/reservations/{$reservationId}")
            ->assertOk();

        $this->assertDatabaseMissing('reservations', ['id' => $reservationId]);
    }

    public function test_an_admin_cannot_create_an_overlapping_active_reservation(): void
    {
        $admin = $this->admin();
        $room = $this->room();

        Reservation::create($this->payload($room->id, ['status' => 'confirmed']));

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/reservations', $this->payload($room->id))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This room is already reserved for the selected dates.');
    }

    public function test_cancelled_reservations_do_not_block_the_same_dates(): void
    {
        $admin = $this->admin();
        $room = $this->room();

        Reservation::create($this->payload($room->id, ['status' => 'cancelled']));

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/reservations', $this->payload($room->id))
            ->assertCreated();
    }

    public function test_reservation_data_is_validated(): void
    {
        $this->actingAs($this->admin(), 'sanctum')
            ->postJson('/api/admin/reservations', [
                'room_id' => 999999,
                'guest_email' => 'not-an-email',
                'check_in_date' => '2030-06-12',
                'check_out_date' => '2030-06-10',
                'adults' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'room_id',
                'guest_name',
                'guest_email',
                'check_out_date',
                'adults',
            ]);
    }

    public function test_non_admin_cannot_manage_reservations(): void
    {
        $user = User::factory()->create(['role' => 'guest']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/reservations')
            ->assertForbidden();
    }

    public function test_generic_update_rejects_check_in_and_check_out_statuses(): void
    {
        $admin = $this->admin();
        $room = $this->room();
        $reservation = Reservation::create($this->payload($room->id));

        foreach (['checked_in', 'checked_out'] as $status) {
            $this->actingAs($admin, 'sanctum')
                ->patchJson("/api/admin/reservations/{$reservation->id}", [
                    'status' => $status,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['status']);
        }
    }

    public function test_generic_update_cannot_change_payment_status(): void
    {
        $admin = $this->admin();
        $room = $this->room();
        $reservation = Reservation::create($this->payload($room->id));

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/reservations/{$reservation->id}", [
                'payment_status' => 'paid',
            ])
            ->assertOk();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_room_type_change_after_deposit_is_rejected(): void
    {
        $admin = $this->admin();
        $firstRoom = $this->room();
        $secondRoomType = RoomType::create([
            'name' => 'Suite',
            'code' => 'STE-'.fake()->unique()->numberBetween(100, 999),
            'capacity' => 4,
            'base_nightly_rate' => 150,
            'status' => 'active',
        ]);
        $secondRoom = Room::create([
            'room_type_id' => $secondRoomType->id,
            'room_number' => '20'.fake()->unique()->numberBetween(1, 9),
            'floor' => 2,
            'status' => 'available',
            'housekeeping_status' => 'ready',
        ]);
        $reservation = Reservation::create($this->payload($firstRoom->id, [
            'total_price' => 160,
            'deposit_amount' => 48,
            'deposit_due' => 48,
            'remaining_amount' => 112,
            'payment_status' => 'unpaid',
        ]));

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/deposit-payment", [
                'payment_method' => 'cash',
            ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/reservations/{$reservation->id}", [
                'room_id' => $secondRoom->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['room_id']);
    }
}
