<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_retrieve_dashboard_data_when_booking_tables_are_not_present(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_rooms', 0)
            ->assertJsonPath('data.available_rooms', 0)
            ->assertJsonPath('data.total_bookings', 0)
            ->assertJsonPath('data.recent_bookings', []);
    }

    public function test_staff_cannot_retrieve_dashboard_data(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertForbidden();
    }

    public function test_guest_cannot_retrieve_dashboard_data(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
    }
}
