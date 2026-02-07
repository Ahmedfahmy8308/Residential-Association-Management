<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * ==========================================================
 * MaintenanceRequest Model
 * ==========================================================
 * Maintenance/repair requests submitted by members.
 *
 * Relationships:
 * - belongsTo User
 */
class MaintenanceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category',
        'priority',
        'status',
        'location',
        'admin_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'date',
        ];
    }

    // ===================== RELATIONSHIPS =====================

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ===================== SCOPES =====================

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }
}
