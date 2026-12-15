<?php

namespace Tests\Feature;

use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminRoomTypeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_a_room_type_preserves_the_current_image_when_it_is_sent_as_a_string(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $roomType = RoomType::create([
            'name' => 'Deluxe Room',
            'code' => 'DLX',
            'capacity' => 2,
            'base_nightly_rate' => 50,
            'image' => 'room-types/deluxe.jpg',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)
            ->putJson("/api/admin/room-types/{$roomType->id}", [
                'name' => 'Deluxe Room Updated',
                'image' => 'http://localhost/storage/room-types/deluxe.jpg',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.image', 'room-types/deluxe.jpg');

        $this->assertDatabaseHas('room_types', [
            'id' => $roomType->id,
            'name' => 'Deluxe Room Updated',
            'image' => 'room-types/deluxe.jpg',
        ]);
    }

    public function test_updating_a_room_type_accepts_a_new_image_file(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $roomType = RoomType::create([
            'name' => 'Deluxe Room',
            'code' => 'DLX',
            'capacity' => 2,
            'base_nightly_rate' => 50,
            'image' => 'room-types/deluxe.jpg',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)
            ->put("/api/admin/room-types/{$roomType->id}", [
                'name' => 'Deluxe Room Updated',
                'image' => UploadedFile::fake()->image('replacement.jpg'),
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.name', 'Deluxe Room Updated');

        $updatedImage = $response->json('data.image');

        $this->assertNotSame('room-types/deluxe.jpg', $updatedImage);
        Storage::disk('public')->assertExists($updatedImage);
    }
}
