<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\Client\ClientHomeService;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    public function __construct(
        private ClientHomeService $homeService
    ) {}

    /**
     * Aggregated storefront home page payload.
     */
    public function __invoke(): JsonResponse
    {
        return ApiResponse::success(
            $this->homeService->getHomeData()
        );
    }
}
