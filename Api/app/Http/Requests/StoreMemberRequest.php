<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates member creation data.
 */
class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            // User fields
            'name'              => 'required|string|max:255',
            'email'             => 'required|email|unique:users,email',
            'password'          => 'required|string|min:6',
            'phone'             => 'nullable|string|max:20',
            'is_active'         => 'nullable|boolean',

            // Profile fields
            'unit_number'       => 'required|string|max:50',
            'building'          => 'nullable|string|max:100',
            'floor'             => 'nullable|integer|min:0',
            'national_id'       => 'nullable|string|max:50',
            'date_of_birth'     => 'nullable|date',
            'family_members'    => 'nullable|integer|min:1',
            'address'           => 'nullable|string|max:500',
            'membership_status' => 'nullable|in:active,inactive,suspended',
            'move_in_date'      => 'nullable|date',
        ];
    }
}
