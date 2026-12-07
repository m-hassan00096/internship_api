<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\ClientPackageIndexRequest;
use App\Services\V1\Client\ClientPackageService;
use Illuminate\Http\JsonResponse;

class PackageController extends Controller
{
    public function __construct(
        private ClientPackageService $packageService
    ) {}

    /**
     * List published furnishing packages with budget ranges, filters, sorting, and pagination.
     */
    public function index(ClientPackageIndexRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->packageService->listPackages($request->validated())
        );
    }

    /**
     * Show full details of a published furnishing package.
     */
    public function show(int $package): JsonResponse
    {
        return ApiResponse::success(
            $this->packageService->getPackageDetails($package)
        );
    }
}
