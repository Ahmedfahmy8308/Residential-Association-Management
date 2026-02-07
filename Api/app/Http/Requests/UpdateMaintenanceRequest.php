<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates maintenance request update data (admin/member).
 */
class UpdateMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'       => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:2000',
            'category'    => 'sometimes|in:plumbing,electrical,structural,cleaning,elevator,parking,other',
            'priority'    => 'sometimes|in:low,medium,high,urgent',
            'status'      => 'sometimes|in:pending,in_progress,completed,rejected',
            'location'    => 'nullable|string|max:255',
            'admin_notes' => 'nullable|string|max:2000',
        ];
    }
}
