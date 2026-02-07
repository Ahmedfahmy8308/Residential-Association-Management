<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates member update data.
 */
class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('member'); // The member ID from route

        return [
            'name'              => 'sometimes|string|max:255',
            'email'             => 'sometimes|email|unique:users,email,' . $userId,
            'password'          => 'nullable|string|min:6',
            'phone'             => 'nullable|string|max:20',
            'is_active'         => 'nullable|boolean',

            'unit_number'       => 'sometimes|string|max:50',
            'building'          => 'nullable|string|max:100',
            'floor'             => 'nullable|integer|min:0',
            'national_id'       => 'nullable|string|max:50',
            'date_of_birth'     => 'nullable|date',
            'family_members'    => 'nullable|integer|min:1',
            'address'           => 'nullable|string|max:500',
            'membership_status' => 'nullable|in:active,inactive,suspended',
            'move_in_date'      => 'nullable|date',
            'move_out_date'     => 'nullable|date',
        ];
    }
}
