<?php

namespace App\Services;

use App\Models\User;
use App\Models\MemberProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * ==========================================================
 * MemberService
 * ==========================================================
 * Business logic for managing association members.
 * - CRUD operations for members
 * - Profile management
 * - Member listing with filtering
 */
class MemberService
{
    /**
     * Get all members with their profiles (paginated).
     */
    public function getAllMembers(array $filters = [], int $perPage = 15)
    {
        $query = User::where('role', 'member')
                     ->with('profile');

        // Apply filters
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->whereHas('profile', function ($q) use ($filters) {
                $q->where('membership_status', $filters['status']);
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new member with profile.
     */
    public function createMember(array $userData, array $profileData): User
    {
        return DB::transaction(function () use ($userData, $profileData) {
            // Create user account
            $user = User::create([
                'name'     => $userData['name'],
                'email'    => $userData['email'],
                'password' => Hash::make($userData['password']),
                'role'     => 'member',
                'phone'    => $userData['phone'] ?? null,
                'is_active' => $userData['is_active'] ?? true,
            ]);

            // Create associated profile
            $user->profile()->create($profileData);

            return $user->load('profile');
        });
    }

    /**
     * Update an existing member and profile.
     */
    public function updateMember(User $user, array $userData, array $profileData = []): User
    {
        return DB::transaction(function () use ($user, $userData, $profileData) {
            // Update user fields (exclude password if not provided)
            $updateData = collect($userData)->except('password')->toArray();
            if (!empty($userData['password'])) {
                $updateData['password'] = Hash::make($userData['password']);
            }
            $user->update($updateData);

            // Update profile if data provided
            if (!empty($profileData) && $user->profile) {
                $user->profile->update($profileData);
            } elseif (!empty($profileData)) {
                $user->profile()->create($profileData);
            }

            return $user->load('profile');
        });
    }

    /**
     * Delete (soft-delete) a member.
     */
    public function deleteMember(User $user): bool
    {
        return $user->delete();
    }

    /**
     * Get a single member by ID with profile.
     */
    public function getMember(int $id): User
    {
        return User::where('role', 'member')
                   ->with('profile')
                   ->findOrFail($id);
    }
}
