<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaintenanceRequest;
use App\Http\Requests\UpdateMaintenanceRequest as UpdateMaintenanceFormRequest;
use App\Models\MaintenanceRequest;
use App\Services\MaintenanceService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class MaintenanceController extends Controller
{
    public function __construct(
        private MaintenanceService $maintenanceService,
        private NotificationService $notificationService
    ) {}

    #[OA\Get(
        path: '/maintenance',
        summary: 'List maintenance requests (members see own, admin sees all)',
        tags: ['Maintenance'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['pending','in_progress','completed','rejected'])),
            new OA\Parameter(name: 'priority', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['low','medium','high','urgent'])),
            new OA\Parameter(name: 'category', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['plumbing','electrical','painting','carpentry','cleaning','elevator','other'])),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [new OA\Response(response: 200, description: 'Paginated maintenance requests')]
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'priority', 'category', 'user_id']);

        // If member, only show their own requests
        if ($request->user()->isMember()) {
            $filters['user_id'] = $request->user()->id;
        }

        $perPage = $request->get('per_page', 15);
        $requests = $this->maintenanceService->getAllRequests($filters, $perPage);

        return $this->success($requests, 'Maintenance requests retrieved.');
    }

    #[OA\Post(
        path: '/maintenance',
        summary: 'Submit a new maintenance request',
        tags: ['Maintenance'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['title','category','priority','description'],
            properties: [
                new OA\Property(property: 'title', type: 'string', example: 'Water leak in bathroom'),
                new OA\Property(property: 'category', type: 'string', enum: ['plumbing','electrical','painting','carpentry','cleaning','elevator','other']),
                new OA\Property(property: 'priority', type: 'string', enum: ['low','medium','high','urgent']),
                new OA\Property(property: 'description', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 201, description: 'Request submitted')]
    )]
    public function store(StoreMaintenanceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $maintenanceRequest = $this->maintenanceService->createRequest($data);

        return $this->success($maintenanceRequest, 'Maintenance request submitted.', 201);
    }

    #[OA\Get(
        path: '/maintenance/{id}',
        summary: 'Get maintenance request details',
        tags: ['Maintenance'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Request details'), new OA\Response(response: 403, description: 'Unauthorized')]
    )]
    public function show(MaintenanceRequest $maintenanceRequest, Request $request): JsonResponse
    {
        // Members can only view their own requests
        if ($request->user()->isMember() && $maintenanceRequest->user_id !== $request->user()->id) {
            return $this->error('Unauthorized.', 403);
        }

        $maintenanceRequest->load('user');

        return $this->success($maintenanceRequest, 'Maintenance request retrieved.');
    }

    #[OA\Put(
        path: '/maintenance/{id}',
        summary: 'Update maintenance request (admin: status/notes, member: details)',
        tags: ['Maintenance'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', enum: ['pending','in_progress','completed','rejected']),
                new OA\Property(property: 'admin_notes', type: 'string'),
                new OA\Property(property: 'estimated_cost', type: 'number'),
            ]
        )),
        responses: [new OA\Response(response: 200, description: 'Updated')]
    )]
    public function update(UpdateMaintenanceFormRequest $request, MaintenanceRequest $maintenanceRequest): JsonResponse
    {
        $data = $request->validated();
        $updated = $this->maintenanceService->updateRequest($maintenanceRequest, $data);

        // Notify the member if status changed
        if (isset($data['status'])) {
            $this->notificationService->sendToUser(
                $maintenanceRequest->user_id,
                'Maintenance Request Updated',
                "Your maintenance request \"{$maintenanceRequest->title}\" status changed to: {$data['status']}",
                'maintenance_update'
            );
        }

        return $this->success($updated, 'Maintenance request updated.');
    }

    #[OA\Delete(
        path: '/maintenance/{id}',
        summary: 'Delete a maintenance request',
        tags: ['Maintenance'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Deleted'), new OA\Response(response: 403, description: 'Unauthorized')]
    )]
    public function destroy(MaintenanceRequest $maintenanceRequest, Request $request): JsonResponse
    {
        // Members can only delete their own pending requests
        if ($request->user()->isMember()) {
            if ($maintenanceRequest->user_id !== $request->user()->id) {
                return $this->error('Unauthorized.', 403);
            }
            if ($maintenanceRequest->status !== 'pending') {
                return $this->error('Can only delete pending requests.', 422);
            }
        }

        $this->maintenanceService->deleteRequest($maintenanceRequest);

        return $this->success(null, 'Maintenance request deleted.');
    }

    #[OA\Get(
        path: '/maintenance/summary',
        summary: 'Get maintenance summary stats',
        tags: ['Maintenance'],
        security: [['bearerAuth' => []]],
        responses: [new OA\Response(response: 200, description: 'Summary stats')]
    )]
    public function summary(): JsonResponse
    {
        $summary = $this->maintenanceService->getSummary();

        return $this->success($summary, 'Maintenance summary retrieved.');
    }
}
