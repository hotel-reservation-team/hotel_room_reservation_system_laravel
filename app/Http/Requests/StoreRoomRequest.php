<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_type_id' => [
                'required',
                'integer',
                'exists:room_types,id',
            ],

            'room_number' => [
                'required',
                'string',
                'max:50',
                'unique:rooms,room_number',
            ],

            'floor' => [
                'required',
                'integer',
                'min:1',
                'max:255',
            ],

            'status' => [
                'sometimes',
                Rule::in(['available', 'occupied', 'maintenance']),
            ],

            'housekeeping_status' => [
                'sometimes',
                Rule::in(['ready', 'dirty', 'cleaning']),
            ],

            'description' => [
                'nullable',
                'string',
            ],
        ];
    }
}
