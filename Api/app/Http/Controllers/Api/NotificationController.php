<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNotificationRequest;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class NotificationController extends Controller
{
    public function __construct(
        private NotificationService $notificationService
    ) {}

    #[OA\Get(
        path: '/notifications',
        summary: 'List notifications (admin: all, member: own + broadcasts)',
        tags: ['Notifications'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 20))],
        responses: [new OA\Response(response: 200, description: 'Paginated notifications')]
    )]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Admin sees all; members see their own + broadcasts
        if ($user->isAdmin()) {
            $notifications = $this->notificationService->getAllNotifications(
                $request->get('per_page', 20)
            );
        } else {
            $notifications = $this->notificationService->getUserNotifications(
                $user->id,
                $request->get('per_page', 20)
            );
        }

        return $this->success($notifications, 'Notifications retrieved.');
    }

    #[OA\Post(
        path: '/notifications',
        summary: 'Send a notification (Admin) — to user or broadcast',
        tags: ['Notifications'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['title','message'],
            properties: [
                new OA\Property(property: 'user_id', type: 'integer', description: 'Target user (omit for broadcast)'),
                new OA\Property(property: 'title', type: 'string', example: 'Building Notice'),
                new OA\Property(property: 'message', type: 'string', example: 'Water shutoff Friday 9-12'),
                new OA\Property(property: 'type', type: 'string', enum: ['general','payment_reminder','maintenance_update','announcement','warning']),
                new OA\Property(property: 'is_broadcast', type: 'boolean', example: true),
            ]
        )),
        responses: [new OA\Response(response: 201, description: 'Notification sent')]
    )]
    public function store(StoreNotificationRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (!empty($data['is_broadcast']) && $data['is_broadcast']) {
            $notification = $this->notificationService->broadcast(
                $data['title'],
                $data['message'],
                $data['type'] ?? 'announcement'
            );
        } else {
            $notification = $this->notificationService->sendToUser(
                $data['user_id'],
                $data['title'],
                $data['message'],
                $data['type'] ?? 'info'
            );
        }

        return $this->success($notification, 'Notification sent.', 201);
    }

    #[OA\Put(
        path: '/notifications/{id}/read',
        summary: 'Mark a notification as read',
        tags: ['Notifications'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Marked as read')]
    )]
    public function markAsRead(Notification $notification): JsonResponse
    {
        $updated = $this->notificationService->markAsRead($notification);

        return $this->success($updated, 'Notification marked as read.');
    }

    #[OA\Post(
        path: '/notifications/read-all',
        summary: 'Mark all notifications as read',
        tags: ['Notifications'],
        security: [['bearerAuth' => []]],
        responses: [new OA\Response(response: 200, description: 'All marked as read')]
    )]
    public function markAllAsRead(Request $request): JsonResponse
    {
        $count = $this->notificationService->markAllAsRead($request->user()->id);

        return $this->success(['marked' => $count], 'All notifications marked as read.');
    }

    #[OA\Get(
        path: '/notifications/unread-count',
        summary: 'Get unread notification count',
        tags: ['Notifications'],
        security: [['bearerAuth' => []]],
        responses: [new OA\Response(response: 200, description: 'Unread count')]
    )]
    public function unreadCount(Request $request): JsonResponse
    {
        $count = $this->notificationService->getUnreadCount($request->user()->id);

        return $this->success(['count' => $count], 'Unread count retrieved.');
    }

    #[OA\Delete(
        path: '/notifications/{id}',
        summary: 'Delete a notification (Admin)',
        tags: ['Notifications'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Deleted')]
    )]
    public function destroy(Notification $notification): JsonResponse
    {
        $this->notificationService->deleteNotification($notification);

        return $this->success(null, 'Notification deleted.');
    }
}
