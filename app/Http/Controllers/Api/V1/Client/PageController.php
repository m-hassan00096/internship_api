<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Client\ClientPageResource;
use App\Services\V1\Client\ClientCmsService;
use Illuminate\Http\JsonResponse;

class PageController extends Controller
{
    public function __construct(
        private ClientCmsService $cmsService
    ) {}

    /**
     * Show an active CMS page (e.g. terms-and-conditions, privacy-policy) by slug.
     */
    public function __invoke(string $slug): JsonResponse
    {
        return ApiResponse::success(
            new ClientPageResource($this->cmsService->getActivePageBySlug($slug))
        );
    }
}
