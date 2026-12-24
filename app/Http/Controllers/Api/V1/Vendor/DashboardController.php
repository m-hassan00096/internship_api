<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\Vendor\VendorDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private VendorDashboardService $dashboardService
    ) {}

    /**
     * Return overview metrics, quota usage, and recent activity for the vendor dashboard.
     */
    public function __invoke(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->dashboardService->getOverview($request->user())
        );
    }
}
