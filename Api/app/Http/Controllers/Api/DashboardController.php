<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService
    ) {}

    #[OA\Get(
        path: '/dashboard/stats',
        summary: 'Get all dashboard overview statistics',
        tags: ['Dashboard'],
        security: [['bearerAuth' => []]],
        responses: [new OA\Response(response: 200, description: 'Dashboard stats')]
    )]
    public function stats(): JsonResponse
    {
        $stats = $this->dashboardService->getStats();

        return $this->success($stats, 'Dashboard statistics retrieved.');
    }

    #[OA\Get(
        path: '/dashboard/activity',
        summary: 'Get recent activity feed',
        tags: ['Dashboard'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 10))],
        responses: [new OA\Response(response: 200, description: 'Recent activity')]
    )]
    public function activity(Request $request): JsonResponse
    {
        $limit = $request->get('limit', 10);
        $activity = $this->dashboardService->getRecentActivity($limit);

        return $this->success($activity, 'Recent activity retrieved.');
    }

    #[OA\Get(
        path: '/reports/financial',
        summary: 'Generate financial report for a date range',
        tags: ['Dashboard'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'from_date', in: 'query', required: true, schema: new OA\Schema(type: 'string', format: 'date', example: '2024-01-01')),
            new OA\Parameter(name: 'to_date', in: 'query', required: true, schema: new OA\Schema(type: 'string', format: 'date', example: '2024-12-31')),
        ],
        responses: [new OA\Response(response: 200, description: 'Financial report'), new OA\Response(response: 422, description: 'Validation error')]
    )]
    public function financialReport(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        $report = $this->dashboardService->getFinancialReport(
            $request->get('from_date'),
            $request->get('to_date')
        );

        return $this->success($report, 'Financial report generated.');
    }

    #[OA\Get(
        path: '/reports/members',
        summary: 'Member status report',
        tags: ['Dashboard'],
        security: [['bearerAuth' => []]],
        responses: [new OA\Response(response: 200, description: 'Member report')]
    )]
    public function memberReport(): JsonResponse
    {
        $report = $this->dashboardService->getMemberReport();

        return $this->success($report, 'Member report generated.');
    }
}
