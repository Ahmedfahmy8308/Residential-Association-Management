<?php

/**
 * ==========================================================
 * API Routes
 * ==========================================================
 * All routes return JSON. Protected routes require a valid
 * Sanctum token sent as: Authorization: Bearer <token>
 *
 * Public:
 *   POST /api/login
 *
 * Authenticated (any role):
 *   POST /api/logout
 *   GET  /api/me
 *   GET  /api/notifications
 *   etc.
 *
 * Admin Only:
 *   Members CRUD, Dashboard, Reports, etc.
 */

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MaintenanceController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SubscriptionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (No authentication required)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Protected Routes (Require valid token)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // ── Auth ──────────────────────────────────────────
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // ── Notifications (all authenticated users) ──────
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // ── Maintenance Requests (all authenticated users) ──
    Route::get('/maintenance', [MaintenanceController::class, 'index']);
    Route::post('/maintenance', [MaintenanceController::class, 'store']);
    Route::get('/maintenance/{maintenanceRequest}', [MaintenanceController::class, 'show']);
    Route::delete('/maintenance/{maintenanceRequest}', [MaintenanceController::class, 'destroy']);

    // ── Complaints (all authenticated users) ─────────
    Route::get('/complaints', [ComplaintController::class, 'index']);
    Route::post('/complaints', [ComplaintController::class, 'store']);
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show']);
    Route::delete('/complaints/{complaint}', [ComplaintController::class, 'destroy']);

    /*
    |----------------------------------------------------------------------
    | Admin-Only Routes
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {

        // ── Members CRUD ─────────────────────────────
        Route::apiResource('members', MemberController::class);

        // ── Subscriptions CRUD ───────────────────────
        Route::get('/subscriptions/user/{userId}', [SubscriptionController::class, 'userSubscriptions']);
        Route::apiResource('subscriptions', SubscriptionController::class);

        // ── Payments CRUD ────────────────────────────
        Route::get('/payments/summary', [PaymentController::class, 'summary']);
        Route::get('/payments/user/{userId}', [PaymentController::class, 'userPayments']);
        Route::apiResource('payments', PaymentController::class);

        // ── Maintenance (admin actions) ──────────────
        Route::put('/maintenance/{maintenanceRequest}', [MaintenanceController::class, 'update']);
        Route::get('/maintenance-summary', [MaintenanceController::class, 'summary']);

        // ── Complaints (admin actions) ───────────────
        Route::put('/complaints/{complaint}', [ComplaintController::class, 'update']);
        Route::get('/complaints-summary', [ComplaintController::class, 'summary']);

        // ── Notifications (admin send/delete) ────────
        Route::post('/notifications', [NotificationController::class, 'store']);
        Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);

        // ── Dashboard & Reports ──────────────────────
        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
        Route::get('/dashboard/activity', [DashboardController::class, 'activity']);
        Route::get('/reports/financial', [DashboardController::class, 'financialReport']);
        Route::get('/reports/members', [DashboardController::class, 'memberReport']);
    });
});
