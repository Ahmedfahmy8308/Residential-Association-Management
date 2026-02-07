<?php

namespace App\Services;

use App\Models\MaintenanceRequest;

/**
 * ==========================================================
 * MaintenanceService
 * ==========================================================
 * Business logic for maintenance request management:
 * - Submit new requests
 * - Update status (workflow)
 * - Filter and list requests
 */
class MaintenanceService
{
    /**
     * Get all maintenance requests (paginated) with filters.
     */
    public function getAllRequests(array $filters = [], int $perPage = 15)
    {
        $query = MaintenanceRequest::with('user');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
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
     * Get requests for a specific user.
     */
    public function getUserRequests(int $userId)
    {
        return MaintenanceRequest::where('user_id', $userId)
                                 ->latest()
                                 ->get();
    }

    /**
     * Create a new maintenance request.
     */
    public function createRequest(array $data): MaintenanceRequest
    {
        return MaintenanceRequest::create($data);
    }

    /**
     * Update a maintenance request.
     */
    public function updateRequest(MaintenanceRequest $request, array $data): MaintenanceRequest
    {
        // Auto-set resolved_at when status changes to completed
        if (isset($data['status']) && $data['status'] === 'completed' && !$request->resolved_at) {
            $data['resolved_at'] = now()->toDateString();
        }

        $request->update($data);
        return $request->fresh();
    }

    /**
     * Delete a maintenance request.
     */
    public function deleteRequest(MaintenanceRequest $request): bool
    {
        return $request->delete();
    }

    /**
     * Get summary statistics.
     */
    public function getSummary(): array
    {
        return [
            'total'       => MaintenanceRequest::count(),
            'pending'     => MaintenanceRequest::pending()->count(),
            'in_progress' => MaintenanceRequest::inProgress()->count(),
            'completed'   => MaintenanceRequest::where('status', 'completed')->count(),
            'rejected'    => MaintenanceRequest::where('status', 'rejected')->count(),
        ];
    }
}
