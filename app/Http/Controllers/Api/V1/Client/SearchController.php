<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\ClientSearchRequest;
use App\Services\V1\Client\ClientSearchService;
use Illuminate\Http\JsonResponse;

class SearchController extends Controller
{
    public function __construct(
        private ClientSearchService $searchService
    ) {}

    /**
     * Global storefront search across rooms, packages, and showrooms.
     */
    public function __invoke(ClientSearchRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->searchService->search($request->validated())
        );
    }
}
