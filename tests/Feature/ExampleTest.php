<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_room_availability_api_returns_a_successful_response(): void
    {
        $response = $this->getJson('/api/rooms/availability?check_in_date=2030-06-10&check_out_date=2030-06-12');

        $response->assertStatus(200);
    }
}
