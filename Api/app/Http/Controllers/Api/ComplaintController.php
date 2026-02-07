<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintRequest;
use App\Http\Requests\UpdateComplaintRequest;
use App\Models\Complaint;
use App\Services\ComplaintService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ComplaintController extends Controller
{
    public function __construct(
        private ComplaintService $complaintService,
        private NotificationService $notificationService
    ) {}

    #[OA\Get(
        path: '/complaints',
        summary: 'List complaints (members see own, admin sees all)',
        tags: ['Complaints'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['open','under_review','resolved','closed'])),
            new OA\Parameter(name: 'category', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['noise','parking','cleanliness','security','neighbor','management','other'])),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [new OA\Response(response: 200, description: 'Paginated complaints')]
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'category', 'user_id']);

        // Members only see their own complaints
        if ($request->user()->isMember()) {
            $filters['user_id'] = $request->user()->id;
        }

        $perPage = $request->get('per_page', 15);
        $complaints = $this->complaintService->getAllComplaints($filters, $perPage);

        return $this->success($complaints, 'Complaints retrieved.');
    }

    #[OA\Post(
        path: '/complaints',
        summary: 'Submit a new complaint',
        tags: ['Complaints'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['subject','category','description'],
            properties: [
                new OA\Property(property: 'subject', type: 'string', example: 'Noise from unit B-301'),
                new OA\Property(property: 'category', type: 'string', enum: ['noise','parking','cleanliness','security','neighbor','management','other']),
                new OA\Property(property: 'description', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 201, description: 'Complaint filed')]
    )]
    public function store(StoreComplaintRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $complaint = $this->complaintService->createComplaint($data);

        return $this->success($complaint, 'Complaint filed successfully.', 201);
    }

    #[OA\Get(
        path: '/complaints/{id}',
        summary: 'Get complaint details',
        tags: ['Complaints'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Complaint details'), new OA\Response(response: 403, description: 'Unauthorized')]
    )]
    public function show(Complaint $complaint, Request $request): JsonResponse
    {
        // Members can only view their own complaints
        if ($request->user()->isMember() && $complaint->user_id !== $request->user()->id) {
            return $this->error('Unauthorized.', 403);
        }

        $complaint->load('user');

        return $this->success($complaint, 'Complaint retrieved.');
    }

    #[OA\Put(
        path: '/complaints/{id}',
        summary: 'Update / respond to a complaint (Admin)',
        tags: ['Complaints'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', enum: ['open','under_review','resolved','closed']),
                new OA\Property(property: 'response', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 200, description: 'Complaint updated')]
    )]
    public function update(UpdateComplaintRequest $request, Complaint $complaint): JsonResponse
    {
        $data = $request->validated();
        $updated = $this->complaintService->updateComplaint($complaint, $data);

        // Notify the member if status changed
        if (isset($data['status'])) {
            $this->notificationService->sendToUser(
                $complaint->user_id,
                'Complaint Updated',
                "Your complaint \"{$complaint->subject}\" status changed to: {$data['status']}",
                'complaint_update'
            );
        }

        return $this->success($updated, 'Complaint updated.');
    }

    #[OA\Delete(
        path: '/complaints/{id}',
        summary: 'Delete a complaint',
        tags: ['Complaints'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Deleted')]
    )]
    public function destroy(Complaint $complaint, Request $request): JsonResponse
    {
        // Members can only delete their own open complaints
        if ($request->user()->isMember()) {
            if ($complaint->user_id !== $request->user()->id) {
                return $this->error('Unauthorized.', 403);
            }
            if ($complaint->status !== 'open') {
                return $this->error('Can only delete open complaints.', 422);
            }
        }

        $this->complaintService->deleteComplaint($complaint);

        return $this->success(null, 'Complaint deleted.');
    }

    #[OA\Get(
        path: '/complaints/summary',
        summary: 'Get complaints summary stats',
        tags: ['Complaints'],
        security: [['bearerAuth' => []]],
        responses: [new OA\Response(response: 200, description: 'Summary stats')]
    )]
    public function summary(): JsonResponse
    {
        $summary = $this->complaintService->getSummary();

        return $this->success($summary, 'Complaints summary retrieved.');
    }
}
