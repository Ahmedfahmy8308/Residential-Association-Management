<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubscriptionRequest;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService
    ) {}

    #[OA\Get(
        path: '/subscriptions',
        summary: 'List all subscriptions',
        tags: ['Subscriptions'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['active','expired','pending','cancelled'])),
            new OA\Parameter(name: 'type', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['monthly','quarterly','yearly'])),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [new OA\Response(response: 200, description: 'Paginated subscriptions')]
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'type', 'user_id']);
        $perPage = $request->get('per_page', 15);

        $subscriptions = $this->subscriptionService->getAllSubscriptions($filters, $perPage);

        return $this->success($subscriptions, 'Subscriptions retrieved.');
    }

    #[OA\Post(
        path: '/subscriptions',
        summary: 'Create a subscription',
        tags: ['Subscriptions'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['user_id','type','amount','start_date','end_date'],
            properties: [
                new OA\Property(property: 'user_id', type: 'integer', example: 2),
                new OA\Property(property: 'type', type: 'string', enum: ['monthly','quarterly','yearly']),
                new OA\Property(property: 'amount', type: 'number', example: 500),
                new OA\Property(property: 'start_date', type: 'string', format: 'date'),
                new OA\Property(property: 'end_date', type: 'string', format: 'date'),
                new OA\Property(property: 'status', type: 'string', enum: ['active','pending']),
                new OA\Property(property: 'notes', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 201, description: 'Subscription created'), new OA\Response(response: 422, description: 'Validation error')]
    )]
    public function store(StoreSubscriptionRequest $request): JsonResponse
    {
        $subscription = $this->subscriptionService->createSubscription($request->validated());

        return $this->success($subscription, 'Subscription created.', 201);
    }

    #[OA\Get(
        path: '/subscriptions/{id}',
        summary: 'Get a subscription with user & payments',
        tags: ['Subscriptions'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Subscription details'), new OA\Response(response: 404, description: 'Not found')]
    )]
    public function show(Subscription $subscription): JsonResponse
    {
        $subscription->load(['user', 'payments']);

        return $this->success($subscription, 'Subscription retrieved.');
    }

    #[OA\Put(
        path: '/subscriptions/{id}',
        summary: 'Update a subscription',
        tags: ['Subscriptions'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'type', type: 'string'),
                new OA\Property(property: 'amount', type: 'number'),
                new OA\Property(property: 'status', type: 'string'),
                new OA\Property(property: 'notes', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 200, description: 'Updated')]
    )]
    public function update(Request $request, Subscription $subscription): JsonResponse
    {
        $validated = $request->validate([
            'type'       => 'sometimes|in:monthly,quarterly,yearly',
            'amount'     => 'sometimes|numeric|min:0',
            'start_date' => 'sometimes|date',
            'end_date'   => 'sometimes|date|after:start_date',
            'status'     => 'sometimes|in:active,expired,cancelled,pending',
            'notes'      => 'nullable|string|max:1000',
        ]);

        $updated = $this->subscriptionService->updateSubscription($subscription, $validated);

        return $this->success($updated, 'Subscription updated.');
    }

    #[OA\Delete(
        path: '/subscriptions/{id}',
        summary: 'Cancel a subscription',
        tags: ['Subscriptions'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Cancelled')]
    )]
    public function destroy(Subscription $subscription): JsonResponse
    {
        $cancelled = $this->subscriptionService->cancelSubscription($subscription);

        return $this->success($cancelled, 'Subscription cancelled.');
    }

    #[OA\Get(
        path: '/subscriptions/user/{userId}',
        summary: 'Get subscriptions for a specific user',
        tags: ['Subscriptions'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'userId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'User subscriptions')]
    )]
    public function userSubscriptions(int $userId): JsonResponse
    {
        $subscriptions = $this->subscriptionService->getUserSubscriptions($userId);

        return $this->success($subscriptions, 'User subscriptions retrieved.');
    }
}
