<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * ==========================================================
 * MemberProfile Model
 * ==========================================================
 * Extended profile for members with unit and personal info.
 *
 * Relationships:
 * - belongsTo User
 */
class MemberProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'unit_number',
        'building',
        'floor',
        'national_id',
        'date_of_birth',
        'family_members',
        'address',
        'membership_status',
        'move_in_date',
        'move_out_date',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'move_in_date'  => 'date',
            'move_out_date'  => 'date',
            'floor'          => 'integer',
            'family_members' => 'integer',
        ];
    }

    // ===================== RELATIONSHIPS =====================

    /**
     * The user this profile belongs to.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
