<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * ==========================================================
 * PaymentService
 * ==========================================================
 * Handles payment processing and tracking:
 * - Record payments
 * - Generate receipt numbers
 * - Payment reports and filtering
 */
class PaymentService
{
    /**
     * Get all payments (paginated) with filters.
     */
    public function getAllPayments(array $filters = [], int $perPage = 15)
    {
        $query = Payment::with(['user', 'subscription']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (!empty($filters['from_date']) && !empty($filters['to_date'])) {
            $query->dateRange($filters['from_date'], $filters['to_date']);
        }

        return $query->latest('payment_date')->paginate($perPage);
    }

    /**
     * Get payments for a specific user.
     */
    public function getUserPayments(int $userId)
    {
        return Payment::where('user_id', $userId)
                      ->with('subscription')
                      ->latest('payment_date')
                      ->get();
    }

    /**
     * Record a new payment.
     */
    public function createPayment(array $data): Payment
    {
        // Generate unique receipt number
        $data['receipt_number'] = $this->generateReceiptNumber();

        return Payment::create($data);
    }

    /**
     * Update payment record.
     */
    public function updatePayment(Payment $payment, array $data): Payment
    {
        $payment->update($data);
        return $payment->fresh();
    }

    /**
     * Delete a payment record.
     */
    public function deletePayment(Payment $payment): bool
    {
        return $payment->delete();
    }

    /**
     * Get payment summary for reports.
     */
    public function getPaymentSummary(string $from = null, string $to = null): array
    {
        $query = Payment::query();

        if ($from && $to) {
            $query->dateRange($from, $to);
        }

        return [
            'total_collected'  => (clone $query)->paid()->sum('amount'),
            'total_pending'    => (clone $query)->pending()->sum('amount'),
            'payment_count'    => (clone $query)->paid()->count(),
            'pending_count'    => (clone $query)->pending()->count(),
        ];
    }

    /**
     * Generate a unique receipt number (e.g., RCP-20260207-ABC123).
     */
    private function generateReceiptNumber(): string
    {
        return 'RCP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    }
}
