<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * ==========================================================
 * Complaint Model
 * ==========================================================
 * Complaints filed by residents.
 *
 * Relationships:
 * - belongsTo User
 */
class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subject',
        'description',
        'category',
        'status',
        'admin_response',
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

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }
}
