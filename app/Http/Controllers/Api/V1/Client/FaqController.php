<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\ClientFaqIndexRequest;
use App\Services\V1\Client\ClientCmsService;
use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    public function __construct(
        private ClientCmsService $cmsService
    ) {}

    /**
     * Public localized FAQs grouped by category with search filtering.
     */
    public function __invoke(ClientFaqIndexRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->cmsService->listFaqs($request->validated())
        );
    }
}
