<?php

namespace Tests\Feature\Admin;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function room(float $rate = 80): Room
    {
        $roomType = RoomType::create([
            'name' => 'Standard',
            'code' => 'STD-'.fake()->unique()->numberBetween(100, 999),
            'capacity' => 2,
            'base_nightly_rate' => $rate,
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

    private function reservationPayload(int $roomId, string $checkIn, string $checkOut): array
    {
        return [
            'room_id' => $roomId,
            'guest_name' => 'Payment Guest',
            'guest_email' => 'payment@example.com',
            'guest_phone' => '012345678',
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'adults' => 2,
            'children' => 0,
        ];
    }

    private function createReservation(User $admin, Room $room, string $checkIn, string $checkOut): Reservation
    {
        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/reservations', $this->reservationPayload($room->id, $checkIn, $checkOut))
            ->assertCreated();

        return Reservation::findOrFail($response->json('data.id'));
    }

    private function recordDeposit(User $admin, Reservation $reservation): void
    {
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/deposit-payment", [
                'payment_method' => 'cash',
            ])
            ->assertCreated();
    }

    public function test_initial_deposit_is_recorded_without_accepting_an_amount(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-12');

        $this->assertSame('48.00', $reservation->deposit_due);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/deposit-payment", [
                'payment_method' => 'bank_transfer',
                'amount' => 1,
                'transaction_reference' => 'BANK-001',
            ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '48.00')
            ->assertJsonPath('data.payment_type', 'deposit');

        $reservation->refresh();
        $this->assertSame('0.00', $reservation->deposit_due);
        $this->assertSame('confirmed', $reservation->status);
        $this->assertSame('partially_paid', $reservation->payment_status);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_duplicate_deposit_payment_is_rejected(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-12');

        $this->recordDeposit($admin, $reservation);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/deposit-payment", [
                'payment_method' => 'cash',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_reducing_nights_after_deposit_keeps_payment_and_does_not_refund(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-15');
        $this->recordDeposit($admin, $reservation);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/reservations/{$reservation->id}", [
                'check_out_date' => '2030-06-12',
            ])
            ->assertOk()
            ->assertJsonPath('data.total_price', '160.00')
            ->assertJsonPath('data.deposit_due', '0.00')
            ->assertJsonPath('data.remaining_amount', '112.00')
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['amount' => 120.00]);
    }

    public function test_extending_nights_after_deposit_requires_only_the_additional_deposit(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-12');
        $this->recordDeposit($admin, $reservation);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/reservations/{$reservation->id}", [
                'check_out_date' => '2030-06-15',
            ])
            ->assertOk()
            ->assertJsonPath('data.total_price', '400.00')
            ->assertJsonPath('data.deposit_due', '72.00')
            ->assertJsonPath('data.remaining_amount', '280.00');

        $this->recordDeposit($admin, $reservation->fresh());

        $reservation->refresh();
        $this->assertSame('0.00', $reservation->deposit_due);
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseHas('payments', ['amount' => 48.00]);
        $this->assertDatabaseHas('payments', ['amount' => 72.00]);
    }

    public function test_check_in_payment_requires_deposit_and_then_closes_remaining_balance(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-12');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/check-in-payment", [
                'payment_method' => 'cash',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reservation']);

        $this->recordDeposit($admin, $reservation);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/check-in-payment", [
                'payment_method' => 'bank_transfer',
                'transaction_reference' => 'BANK-002',
            ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '112.00')
            ->assertJsonPath('data.payment_type', 'check_in');

        $reservation->refresh();
        $this->assertSame('0.00', $reservation->remaining_amount);
        $this->assertSame('paid', $reservation->payment_status);
        $this->assertDatabaseCount('payments', 2);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/check-in-payment", [
                'payment_method' => 'cash',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_cancelled_reservation_cannot_receive_payment(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-12');

        $reservation->update(['status' => 'cancelled']);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/deposit-payment", [
                'payment_method' => 'cash',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reservation']);

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_deposit_payment_rejects_checked_in_and_checked_out_reservations(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-12');

        foreach (['checked_in', 'checked_out'] as $status) {
            $reservation->update(['status' => $status]);

            $this->actingAs($admin, 'sanctum')
                ->postJson("/api/admin/reservations/{$reservation->id}/deposit-payment", [
                    'payment_method' => 'cash',
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['reservation']);
        }
    }

    public function test_payment_method_is_validated(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-12');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reservations/{$reservation->id}/deposit-payment", [
                'payment_method' => 'card',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_method']);
    }

    public function test_reservation_detail_returns_payment_history_and_recorder(): void
    {
        $admin = $this->admin();
        $reservation = $this->createReservation($admin, $this->room(), '2030-06-10', '2030-06-12');
        $this->recordDeposit($admin, $reservation);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/reservations/{$reservation->id}")
            ->assertOk()
            ->assertJsonPath('data.payments.0.payment_type', 'deposit')
            ->assertJsonPath('data.payments.0.recorded_by.id', $admin->id)
            ->assertJsonPath('data.payments.0.recorded_by.name', $admin->name);
    }
}
