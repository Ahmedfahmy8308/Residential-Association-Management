<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {}

    #[OA\Get(
        path: '/payments',
        summary: 'List all payments',
        tags: ['Payments'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['paid','pending','failed','refunded'])),
            new OA\Parameter(name: 'payment_method', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['cash','bank_transfer','online','check'])),
            new OA\Parameter(name: 'from_date', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'to_date', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [new OA\Response(response: 200, description: 'Paginated payments')]
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'user_id', 'payment_method', 'from_date', 'to_date']);
        $perPage = $request->get('per_page', 15);

        $payments = $this->paymentService->getAllPayments($filters, $perPage);

        return $this->success($payments, 'Payments retrieved.');
    }

    #[OA\Post(
        path: '/payments',
        summary: 'Record a new payment',
        tags: ['Payments'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['user_id','amount','payment_method','status'],
            properties: [
                new OA\Property(property: 'user_id', type: 'integer', example: 2),
                new OA\Property(property: 'subscription_id', type: 'integer'),
                new OA\Property(property: 'amount', type: 'number', example: 500),
                new OA\Property(property: 'payment_method', type: 'string', enum: ['cash','bank_transfer','online','check']),
                new OA\Property(property: 'status', type: 'string', enum: ['paid','pending']),
                new OA\Property(property: 'notes', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 201, description: 'Payment recorded')]
    )]
    public function store(StorePaymentRequest $request): JsonResponse
    {
        $payment = $this->paymentService->createPayment($request->validated());

        return $this->success($payment, 'Payment recorded.', 201);
    }

    #[OA\Get(
        path: '/payments/{id}',
        summary: 'Get payment details',
        tags: ['Payments'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Payment details')]
    )]
    public function show(Payment $payment): JsonResponse
    {
        $payment->load(['user', 'subscription']);

        return $this->success($payment, 'Payment retrieved.');
    }

    #[OA\Put(
        path: '/payments/{id}',
        summary: 'Update a payment',
        tags: ['Payments'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'amount', type: 'number'),
                new OA\Property(property: 'status', type: 'string'),
                new OA\Property(property: 'payment_method', type: 'string'),
                new OA\Property(property: 'notes', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 200, description: 'Payment updated')]
    )]
    public function update(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'amount'         => 'sometimes|numeric|min:0',
            'payment_date'   => 'sometimes|date',
            'payment_method' => 'sometimes|in:cash,bank_transfer,online,check',
            'status'         => 'sometimes|in:paid,pending,failed,refunded',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $updated = $this->paymentService->updatePayment($payment, $validated);

        return $this->success($updated, 'Payment updated.');
    }

    #[OA\Delete(
        path: '/payments/{id}',
        summary: 'Delete a payment',
        tags: ['Payments'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Payment deleted')]
    )]
    public function destroy(Payment $payment): JsonResponse
    {
        $this->paymentService->deletePayment($payment);

        return $this->success(null, 'Payment deleted.');
    }

    #[OA\Get(
        path: '/payments/user/{userId}',
        summary: 'Get payments for a specific user',
        tags: ['Payments'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'userId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'User payments')]
    )]
    public function userPayments(int $userId): JsonResponse
    {
        $payments = $this->paymentService->getUserPayments($userId);

        return $this->success($payments, 'User payments retrieved.');
    }

    #[OA\Get(
        path: '/payments/summary',
        summary: 'Get payment summary stats',
        tags: ['Payments'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'from_date', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'to_date', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [new OA\Response(response: 200, description: 'Payment summary')]
    )]
    public function summary(Request $request): JsonResponse
    {
        $summary = $this->paymentService->getPaymentSummary(
            $request->get('from_date'),
            $request->get('to_date')
        );

        return $this->success($summary, 'Payment summary retrieved.');
    }
}
