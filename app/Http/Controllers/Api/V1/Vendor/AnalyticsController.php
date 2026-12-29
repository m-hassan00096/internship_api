<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Vendor\GetVendorAnalyticsRequest;
use App\Services\V1\Vendor\VendorAnalyticsService;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    public function __construct(
        private VendorAnalyticsService $analyticsService
    ) {}

    /**
     * Return showroom analytics and performance breakdown for the authenticated vendor.
     */
    public function __invoke(GetVendorAnalyticsRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->analyticsService->getAnalytics($request->user(), $request->validated())
        );
    }
}
