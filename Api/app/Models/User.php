<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * ==========================================================
 * User Model
 * ==========================================================
 * Core authentication model with role-based access.
 * Supports 'admin' and 'member' roles.
 *
 * Relationships:
 * - hasOne  MemberProfile (if role = member)
 * - hasMany Subscriptions
 * - hasMany Payments
 * - hasMany MaintenanceRequests
 * - hasMany Complaints
 * - hasMany Notifications
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // ===================== RELATIONSHIPS =====================

    /**
     * A member has one profile with unit/apartment details.
     */
    public function profile()
    {
        return $this->hasOne(MemberProfile::class);
    }

    /**
     * A user can have many subscriptions over time.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * A user can make many payments.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * A user can submit many maintenance requests.
     */
    public function maintenanceRequests()
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    /**
     * A user can submit many complaints.
     */
    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }

    /**
     * A user receives notifications.
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    // ===================== HELPERS =====================

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if the user is a member.
     */
    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    /**
     * Get the active subscription for this user.
     */
    public function activeSubscription()
    {
        return $this->subscriptions()
                    ->where('status', 'active')
                    ->where('end_date', '>=', now())
                    ->latest()
                    ->first();
    }
}
