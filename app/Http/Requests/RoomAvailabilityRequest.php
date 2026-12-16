<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoomAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'check_in_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
            'guests' => ['nullable', 'integer', 'min:1'],
            'room_type' => ['nullable', 'string', 'max:100'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
        ];
    }
}
