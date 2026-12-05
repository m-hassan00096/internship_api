<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\Client\ClientFooterService;
use Illuminate\Http\JsonResponse;

class FooterController extends Controller
{
    public function __construct(
        private ClientFooterService $footerService
    ) {}

    /**
     * Site-wide footer pages and contact details.
     */
    public function __invoke(): JsonResponse
    {
        return ApiResponse::success(
            $this->footerService->getFooter()
        );
    }
}
