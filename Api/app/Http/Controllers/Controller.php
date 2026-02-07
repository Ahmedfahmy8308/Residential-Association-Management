<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

/**
 * ==========================================================
 * Base Controller
 * ==========================================================
 * Provides helper methods for consistent JSON responses.
 */
#[OA\Info(
    version: '1.0.0',
    title: 'Residential Association Management API',
    description: 'RESTful API for managing a residential association — members, subscriptions, payments, maintenance, complaints, and notifications.',
    contact: new OA\Contact(name: 'Admin', email: 'admin@residential.com')
)]
#[OA\Server(url: 'http://localhost:8000/api', description: 'Local Dev')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Token',
    description: 'Enter the token returned from /login'
)]
#[OA\Tag(name: 'Auth', description: 'Authentication endpoints')]
#[OA\Tag(name: 'Members', description: 'Member management (Admin)')]
#[OA\Tag(name: 'Subscriptions', description: 'Subscription management (Admin)')]
#[OA\Tag(name: 'Payments', description: 'Payment management (Admin)')]
#[OA\Tag(name: 'Maintenance', description: 'Maintenance requests (All users)')]
#[OA\Tag(name: 'Complaints', description: 'Complaints (All users)')]
#[OA\Tag(name: 'Notifications', description: 'Notifications (All users)')]
#[OA\Tag(name: 'Dashboard', description: 'Dashboard & Reports (Admin)')]
abstract class Controller
{
    /**
     * Return a success JSON response.
     */
    protected function success($data = null, string $message = 'Success', int $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $code);
    }

    /**
     * Return an error JSON response.
     */
    protected function error(string $message = 'Error', int $code = 400, $errors = null)
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }
}
