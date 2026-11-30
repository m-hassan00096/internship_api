<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\GetDashboardRequest;
use App\Services\V1\Admin\AdminDashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private AdminDashboardService $dashboardService
    ) {}

    public function index(GetDashboardRequest $request): JsonResponse
    {
        $data = $this->dashboardService->getDashboard($request->validated());

        return ApiResponse::success($data);
    }
}
