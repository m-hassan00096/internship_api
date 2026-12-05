<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\Client\ClientHeaderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeaderController extends Controller
{
    public function __construct(
        private ClientHeaderService $headerService
    ) {}

    /**
     * Site-wide navbar data (auth state, client summary, counters, and categories).
     */
    public function __invoke(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->headerService->getHeader($request->user('web'))
        );
    }
}
