<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates notification creation data.
 */
class StoreNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'      => 'nullable|exists:users,id',
            'title'        => 'required|string|max:255',
            'message'      => 'required|string|max:2000',
            'type'         => 'nullable|in:info,warning,success,danger,payment_reminder,maintenance_update,complaint_update,announcement',
            'is_broadcast' => 'nullable|boolean',
        ];
    }
}
