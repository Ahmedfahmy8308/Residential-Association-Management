<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\User;

/**
 * ==========================================================
 * SubscriptionService
 * ==========================================================
 * Manages subscription lifecycle:
 * - Create, update, cancel subscriptions
 * - Track active/expired subscriptions
 * - Auto-expire management
 */
class SubscriptionService
{
    /**
     * Get all subscriptions (paginated) with filters.
     */
    public function getAllSubscriptions(array $filters = [], int $perPage = 15)
    {
        $query = Subscription::with('user');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Get subscriptions for a specific user.
     */
    public function getUserSubscriptions(int $userId)
    {
        return Subscription::where('user_id', $userId)
                           ->with('payments')
                           ->latest()
                           ->get();
    }

    /**
     * Create a new subscription.
     */
    public function createSubscription(array $data): Subscription
    {
        return Subscription::create($data);
    }

    /**
     * Update a subscription.
     */
    public function updateSubscription(Subscription $subscription, array $data): Subscription
    {
        $subscription->update($data);
        return $subscription->fresh();
    }

    /**
     * Cancel a subscription.
     */
    public function cancelSubscription(Subscription $subscription): Subscription
    {
        $subscription->update(['status' => 'cancelled']);
        return $subscription->fresh();
    }

    /**
     * Mark expired subscriptions (can be called via scheduler).
     */
    public function markExpiredSubscriptions(): int
    {
        return Subscription::where('status', 'active')
                           ->where('end_date', '<', now())
                           ->update(['status' => 'expired']);
    }
}
