<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function recordDepositPayment(
        Request $request,
        Reservation $reservation
    ): JsonResponse {
        $validated = $this->validatedPaymentData($request);

        $payment = DB::transaction(function () use ($validated, $reservation, $request) {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->getKey());

            if (!in_array($reservation->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'reservation' => ['Only pending or confirmed reservations can receive deposit payments.'],
                ]);
            }

            $depositDue = round((float) $reservation->deposit_due, 2);

            if ($depositDue <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['There is no deposit due for this reservation.'],
                ]);
            }

            $payment = Payment::create([
                'reservation_id' => $reservation->id,
                'payment_type' => 'deposit',
                'amount' => $depositDue,
                'payment_method' => $validated['payment_method'],
                'transaction_reference' => $validated['transaction_reference'] ?? null,
                'paid_at' => now(),
                'recorded_by' => $request->user()->id,
            ]);

            $reservation->forceFill([
                'deposit_due' => 0,
                'payment_status' => (float) $reservation->remaining_amount > 0
                    ? 'partially_paid'
                    : 'paid',
                'status' => 'confirmed',
            ])->save();

            return $payment->load([
                'reservation',
                'recordedBy:id,name',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Deposit payment recorded successfully.',
            'data' => $payment,
        ], 201);
    }

    public function recordCheckInPayment(
        Request $request,
        Reservation $reservation
    ): JsonResponse {
        $validated = $this->validatedPaymentData($request);

        $payment = DB::transaction(function () use ($validated, $reservation, $request) {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->getKey());

            if ($reservation->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'reservation' => ['Cancelled reservations cannot receive payments.'],
                ]);
            }

            if ($reservation->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'reservation' => ['The reservation must be confirmed before check-in payment.'],
                ]);
            }

            if ((float) $reservation->deposit_due > 0) {
                throw ValidationException::withMessages([
                    'deposit_due' => ['The required deposit must be paid first.'],
                ]);
            }

            $remainingAmount = round((float) $reservation->remaining_amount, 2);

            if ($remainingAmount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['There is no remaining balance for this reservation.'],
                ]);
            }

            $payment = Payment::create([
                'reservation_id' => $reservation->id,
                'payment_type' => 'check_in',
                'amount' => $remainingAmount,
                'payment_method' => $validated['payment_method'],
                'transaction_reference' => $validated['transaction_reference'] ?? null,
                'paid_at' => now(),
                'recorded_by' => $request->user()->id,
            ]);

            $reservation->forceFill([
                'remaining_amount' => 0,
                'payment_status' => 'paid',
            ])->save();

            return $payment->load([
                'reservation',
                'recordedBy:id,name',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Check-in payment recorded successfully.',
            'data' => $payment,
        ], 201);
    }

    private function validatedPaymentData(Request $request): array
    {
        return $request->validate([
            'payment_method' => ['required', 'in:cash,bank_transfer'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
