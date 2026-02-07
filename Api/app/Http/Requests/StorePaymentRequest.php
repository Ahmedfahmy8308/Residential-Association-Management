<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates payment creation/update data.
 */
class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'         => 'required|exists:users,id',
            'subscription_id' => 'nullable|exists:subscriptions,id',
            'amount'          => 'required|numeric|min:0',
            'payment_date'    => 'required|date',
            'payment_method'  => 'required|in:cash,bank_transfer,online,check',
            'status'          => 'nullable|in:paid,pending,failed,refunded',
            'notes'           => 'nullable|string|max:1000',
        ];
    }
}
