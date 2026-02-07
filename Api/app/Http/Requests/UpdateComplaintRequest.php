<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates complaint update data (admin actions).
 */
class UpdateComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject'        => 'sometimes|string|max:255',
            'description'    => 'sometimes|string|max:2000',
            'category'       => 'sometimes|in:noise,parking,cleanliness,security,neighbor_dispute,rule_violation,other',
            'status'         => 'sometimes|in:open,under_review,resolved,closed',
            'admin_response' => 'nullable|string|max:2000',
        ];
    }
}
