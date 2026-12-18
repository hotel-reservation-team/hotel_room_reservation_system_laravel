<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_type_id' => ['sometimes', 'required', 'integer', 'exists:room_types,id'],

            'room_number' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('rooms', 'room_number')->ignore($this->route('room')),
            ],

            'floor' => ['sometimes', 'required', 'integer', 'min:1', 'max:255'],

            'status' => [
                'sometimes',
                Rule::in(['available', 'occupied', 'maintenance']),
            ],

            'housekeeping_status' => [
                'sometimes',
                Rule::in(['ready', 'dirty', 'cleaning']),
            ],

            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
