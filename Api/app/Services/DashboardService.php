<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;

/**
 * ==========================================================
 * DashboardService
 * ==========================================================
 * Aggregates statistics for admin dashboard and reports.
 */
class DashboardService
{
    /**
     * Get overview statistics for the admin dashboard.
     */
    public function getStats(): array
    {
        return [
            'total_members'        => User::where('role', 'member')->count(),
            'active_members'       => User::where('role', 'member')->where('is_active', true)->count(),
            'total_subscriptions'  => Subscription::count(),
            'active_subscriptions' => Subscription::active()->count(),
            'total_payments'       => Payment::paid()->sum('amount'),
            'pending_payments'     => Payment::pending()->sum('amount'),
            'open_maintenance'     => MaintenanceRequest::where('status', '!=', 'completed')->count(),
            'open_complaints'      => Complaint::where('status', '!=', 'resolved')->where('status', '!=', 'closed')->count(),
        ];
    }

    /**
     * Get recent activity for the dashboard.
     */
    public function getRecentActivity(int $limit = 10): array
    {
        return [
            'recent_payments'    => Payment::with('user')
                                           ->latest('payment_date')
                                           ->limit($limit)
                                           ->get(),
            'recent_maintenance' => MaintenanceRequest::with('user')
                                                      ->latest()
                                                      ->limit($limit)
                                                      ->get(),
            'recent_complaints'  => Complaint::with('user')
                                             ->latest()
                                             ->limit($limit)
                                             ->get(),
        ];
    }

    /**
     * Generate financial report for a given period.
     */
    public function getFinancialReport(string $from, string $to): array
    {
        $payments = Payment::whereBetween('payment_date', [$from, $to]);

        return [
            'period'           => ['from' => $from, 'to' => $to],
            'total_collected'  => (clone $payments)->paid()->sum('amount'),
            'total_pending'    => (clone $payments)->pending()->sum('amount'),
            'payment_count'    => (clone $payments)->paid()->count(),
            'by_method'        => (clone $payments)->paid()
                                     ->selectRaw('payment_method, SUM(amount) as total, COUNT(*) as count')
                                     ->groupBy('payment_method')
                                     ->get(),
            'monthly_breakdown' => (clone $payments)->paid()
                                      ->selectRaw('DATE_FORMAT(payment_date, "%Y-%m") as month, SUM(amount) as total')
                                      ->groupBy('month')
                                      ->orderBy('month')
                                      ->get(),
        ];
    }

    /**
     * Generate member status report.
     */
    public function getMemberReport(): array
    {
        return [
            'total'     => User::where('role', 'member')->count(),
            'active'    => User::where('role', 'member')->where('is_active', true)->count(),
            'inactive'  => User::where('role', 'member')->where('is_active', false)->count(),
            'with_active_subscription' => Subscription::active()->distinct('user_id')->count('user_id'),
            'without_subscription' => User::where('role', 'member')
                                          ->whereDoesntHave('subscriptions', function ($q) {
                                              $q->active();
                                          })->count(),
        ];
    }
}
