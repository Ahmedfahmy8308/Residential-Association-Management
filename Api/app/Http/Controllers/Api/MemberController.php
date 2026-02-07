<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Services\MemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class MemberController extends Controller
{
    public function __construct(
        private MemberService $memberService
    ) {}

    #[OA\Get(
        path: '/members',
        summary: 'List all members (with search, status filter, pagination)',
        tags: ['Members'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['active', 'inactive', 'suspended'])),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated members list'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'status', 'is_active']);
        $perPage = $request->get('per_page', 15);

        $members = $this->memberService->getAllMembers($filters, $perPage);

        return $this->success($members, 'Members retrieved.');
    }

    #[OA\Post(
        path: '/members',
        summary: 'Create a new member with profile',
        tags: ['Members'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'unit_number', 'building', 'floor'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Ahmed Ali'),
                    new OA\Property(property: 'email', type: 'string', format: 'email'),
                    new OA\Property(property: 'password', type: 'string', example: 'password123'),
                    new OA\Property(property: 'phone', type: 'string'),
                    new OA\Property(property: 'unit_number', type: 'string', example: 'A-101'),
                    new OA\Property(property: 'building', type: 'string', example: 'A'),
                    new OA\Property(property: 'floor', type: 'string', example: '1'),
                    new OA\Property(property: 'national_id', type: 'string'),
                    new OA\Property(property: 'family_members', type: 'integer', example: 4),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Member created'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(StoreMemberRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Separate user data from profile data
        $userData = collect($validated)->only([
            'name', 'email', 'password', 'phone', 'is_active'
        ])->toArray();

        $profileData = collect($validated)->only([
            'unit_number', 'building', 'floor', 'national_id',
            'date_of_birth', 'family_members', 'address',
            'membership_status', 'move_in_date'
        ])->toArray();

        $member = $this->memberService->createMember($userData, $profileData);

        return $this->success($member, 'Member created successfully.', 201);
    }

    #[OA\Get(
        path: '/members/{id}',
        summary: 'Get a single member with profile',
        tags: ['Members'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Member details'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function show(int $member): JsonResponse
    {
        try {
            $data = $this->memberService->getMember($member);
            return $this->success($data, 'Member retrieved.');
        } catch (\Exception $e) {
            return $this->error('Member not found.', 404);
        }
    }

    #[OA\Put(
        path: '/members/{id}',
        summary: 'Update an existing member',
        tags: ['Members'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'email', type: 'string'),
                new OA\Property(property: 'phone', type: 'string'),
                new OA\Property(property: 'unit_number', type: 'string'),
                new OA\Property(property: 'membership_status', type: 'string', enum: ['active', 'inactive', 'suspended']),
            ]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Member updated'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function update(UpdateMemberRequest $request, int $member): JsonResponse
    {
        try {
            $user = $this->memberService->getMember($member);
            $validated = $request->validated();

            $userData = collect($validated)->only([
                'name', 'email', 'password', 'phone', 'is_active'
            ])->toArray();

            $profileData = collect($validated)->only([
                'unit_number', 'building', 'floor', 'national_id',
                'date_of_birth', 'family_members', 'address',
                'membership_status', 'move_in_date', 'move_out_date'
            ])->toArray();

            $updatedMember = $this->memberService->updateMember($user, $userData, $profileData);

            return $this->success($updatedMember, 'Member updated successfully.');
        } catch (\Exception $e) {
            return $this->error('Member not found.', 404);
        }
    }

    #[OA\Delete(
        path: '/members/{id}',
        summary: 'Soft-delete a member',
        tags: ['Members'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Member deleted'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function destroy(int $member): JsonResponse
    {
        try {
            $user = $this->memberService->getMember($member);
            $this->memberService->deleteMember($user);

            return $this->success(null, 'Member deleted successfully.');
        } catch (\Exception $e) {
            return $this->error('Member not found.', 404);
        }
    }
}
