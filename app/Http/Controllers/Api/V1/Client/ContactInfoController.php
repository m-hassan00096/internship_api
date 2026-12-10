<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Client\ClientContactInfoResource;
use App\Services\V1\Client\ClientCmsService;
use Illuminate\Http\JsonResponse;

class ContactInfoController extends Controller
{
    public function __construct(
        private ClientCmsService $cmsService
    ) {}

    /**
     * Public contact channels and support working hours.
     */
    public function __invoke(): JsonResponse
    {
        return ApiResponse::success(
            new ClientContactInfoResource($this->cmsService->getContactInfo())
        );
    }
}
