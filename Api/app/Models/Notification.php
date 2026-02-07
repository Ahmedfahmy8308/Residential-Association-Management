<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * ==========================================================
 * Notification Model (Custom)
 * ==========================================================
 * Application notifications for users.
 * Can be targeted to one user or broadcast to all.
 *
 * Relationships:
 * - belongsTo User (nullable for broadcasts)
 */
class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'is_read',
        'is_broadcast',
    ];

    protected function casts(): array
    {
        return [
            'is_read'      => 'boolean',
            'is_broadcast'  => 'boolean',
        ];
    }

    // ===================== RELATIONSHIPS =====================

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ===================== SCOPES =====================

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeBroadcasts($query)
    {
        return $query->where('is_broadcast', true);
    }

    /**
     * Get notifications visible to a specific user.
     * Includes both targeted and broadcast notifications.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->orWhere('is_broadcast', true);
        });
    }
}
