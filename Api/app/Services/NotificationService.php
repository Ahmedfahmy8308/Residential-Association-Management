<?php

namespace App\Services;

use App\Models\Notification;

/**
 * ==========================================================
 * NotificationService
 * ==========================================================
 * Handles application notifications:
 * - Send to specific user or broadcast
 * - Mark as read
 * - Fetch user notifications
 */
class NotificationService
{
    /**
     * Get notifications for a specific user (includes broadcasts).
     */
    public function getUserNotifications(int $userId, int $perPage = 20)
    {
        return Notification::forUser($userId)
                           ->latest()
                           ->paginate($perPage);
    }

    /**
     * Get unread count for a user.
     */
    public function getUnreadCount(int $userId): int
    {
        return Notification::forUser($userId)->unread()->count();
    }

    /**
     * Send a notification to a specific user.
     */
    public function sendToUser(int $userId, string $title, string $message, string $type = 'info'): Notification
    {
        return Notification::create([
            'user_id'      => $userId,
            'title'        => $title,
            'message'      => $message,
            'type'         => $type,
            'is_broadcast' => false,
        ]);
    }

    /**
     * Broadcast a notification to all members.
     */
    public function broadcast(string $title, string $message, string $type = 'announcement'): Notification
    {
        return Notification::create([
            'user_id'      => null,
            'title'        => $title,
            'message'      => $message,
            'type'         => $type,
            'is_broadcast' => true,
        ]);
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(Notification $notification): Notification
    {
        $notification->update(['is_read' => true]);
        return $notification;
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllAsRead(int $userId): int
    {
        return Notification::forUser($userId)
                           ->unread()
                           ->update(['is_read' => true]);
    }

    /**
     * Delete a notification.
     */
    public function deleteNotification(Notification $notification): bool
    {
        return $notification->delete();
    }

    /**
     * Get all notifications (admin view).
     */
    public function getAllNotifications(int $perPage = 20)
    {
        return Notification::with('user')
                           ->latest()
                           ->paginate($perPage);
    }
}
