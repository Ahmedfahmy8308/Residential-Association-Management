<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates complaint creation data.
 */
class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject'     => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'category'    => 'required|in:noise,parking,cleanliness,security,neighbor_dispute,rule_violation,other',
        ];
    }
}
