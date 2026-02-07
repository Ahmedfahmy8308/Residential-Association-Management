<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates maintenance request creation data.
 */
class StoreMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'       => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'category'    => 'required|in:plumbing,electrical,structural,cleaning,elevator,parking,other',
            'priority'    => 'nullable|in:low,medium,high,urgent',
            'location'    => 'nullable|string|max:255',
        ];
    }
}
