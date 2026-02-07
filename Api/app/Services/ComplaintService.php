<?php

namespace App\Services;

use App\Models\Complaint;

/**
 * ==========================================================
 * ComplaintService
 * ==========================================================
 * Business logic for complaint management:
 * - File complaints
 * - Admin review and resolution
 * - Filter and list complaints
 */
class ComplaintService
{
    /**
     * Get all complaints (paginated) with filters.
     */
    public function getAllComplaints(array $filters = [], int $perPage = 15)
    {
        $query = Complaint::with('user');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Get complaints for a specific user.
     */
    public function getUserComplaints(int $userId)
    {
        return Complaint::where('user_id', $userId)
                        ->latest()
                        ->get();
    }

    /**
     * Create a new complaint.
     */
    public function createComplaint(array $data): Complaint
    {
        return Complaint::create($data);
    }

    /**
     * Update a complaint (admin actions).
     */
    public function updateComplaint(Complaint $complaint, array $data): Complaint
    {
        // Auto-set resolved_at when status changes to resolved
        if (isset($data['status']) && $data['status'] === 'resolved' && !$complaint->resolved_at) {
            $data['resolved_at'] = now()->toDateString();
        }

        $complaint->update($data);
        return $complaint->fresh();
    }

    /**
     * Delete a complaint.
     */
    public function deleteComplaint(Complaint $complaint): bool
    {
        return $complaint->delete();
    }

    /**
     * Get summary statistics.
     */
    public function getSummary(): array
    {
        return [
            'total'        => Complaint::count(),
            'open'         => Complaint::open()->count(),
            'under_review' => Complaint::where('status', 'under_review')->count(),
            'resolved'     => Complaint::resolved()->count(),
            'closed'       => Complaint::where('status', 'closed')->count(),
        ];
    }
}
