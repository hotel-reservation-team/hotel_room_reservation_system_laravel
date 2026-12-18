<?php

namespace Tests\Feature\Admin;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagementApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function roomType(): RoomType
    {
        return RoomType::create([
            'name' => 'Standard Queen',
            'code' => 'STQ',
            'capacity' => 2,
            'base_nightly_rate' => 80,
            'status' => 'active',
        ]);
    }

    public function test_an_admin_can_create_list_view_update_change_status_and_delete_a_room(): void
    {
        $admin = $this->admin();
        $roomType = $this->roomType();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/rooms', [
                'room_type_id' => $roomType->id,
                'room_number' => '101',
                'floor' => 1,
                'status' => 'available',
                'housekeeping_status' => 'ready',
            ])
            ->assertCreated()
            ->assertJsonPath('data.room_number', '101')
            ->assertJsonPath('data.room_type.id', $roomType->id);

        $roomId = $created->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/rooms')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/rooms/{$roomId}")
            ->assertOk()
            ->assertJsonPath('data.id', $roomId);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/rooms/{$roomId}", [
                'floor' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('data.floor', 2);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/rooms/{$roomId}/status", [
                'status' => 'maintenance',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'maintenance');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/rooms/{$roomId}")
            ->assertOk();

        $this->assertDatabaseMissing('rooms', ['id' => $roomId]);
    }

    public function test_a_non_admin_cannot_manage_rooms(): void
    {
        $user = User::factory()->create(['role' => 'guest']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/rooms')
            ->assertForbidden();
    }

    public function test_room_data_is_validated(): void
    {
        $this->actingAs($this->admin(), 'sanctum')
            ->postJson('/api/admin/rooms', [
                'room_type_id' => 999999,
                'room_number' => '',
                'floor' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'room_type_id',
                'room_number',
                'floor',
            ]);
    }

    public function test_an_admin_can_view_dashboard_totals(): void
    {
        $admin = $this->admin();
        $roomType = $this->roomType();

        $active = Room::create([
            'room_type_id' => $roomType->id,
            'room_number' => '201',
            'floor' => 2,
            'status' => 'available',
            'housekeeping_status' => 'ready',
        ]);

        Room::create([
            'room_type_id' => $roomType->id,
            'room_number' => '202',
            'floor' => 2,
            'status' => 'maintenance',
            'housekeeping_status' => 'ready',
        ]);

        Reservation::create([
            'room_id' => $active->id,
            'check_in_date' => '2030-06-10',
            'check_out_date' => '2030-06-12',
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.rooms.total', 2)
            ->assertJsonPath('data.rooms.active', 1)
            ->assertJsonPath('data.reservations.confirmed', 1);
    }
}
