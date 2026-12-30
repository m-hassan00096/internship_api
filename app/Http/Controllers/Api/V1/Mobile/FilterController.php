<?php

namespace App\Http\Controllers\Api\V1\Mobile;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Mobile\MobileFilterIndexRequest;
use App\Services\V1\Client\ClientPackageService;
use App\Services\V1\Client\ClientRoomService;
use App\Services\V1\Client\ClientShowroomService;
use Illuminate\Http\JsonResponse;

class FilterController extends Controller
{
    public function __construct(
        private ClientRoomService $roomService,
        private ClientPackageService $packageService,
        private ClientShowroomService $showroomService
    ) {}

    /**
     * Return all mobile filter options, or a specific filter group/key by `type`.
     */
    public function __invoke(MobileFilterIndexRequest $request): JsonResponse
    {
        $type = (string) ($request->validated('type') ?? 'all');

        $data = match ($type) {
            'rooms' => $this->roomService->getCatalogFilters(),
            'packages' => $this->packageService->getMobileFilters(),
            'showrooms' => $this->showroomService->getFilterOptions(),
            'tags',
            'categories',
            'cities',
            'areas',
            'priceRange',
            'availabilityStatuses' => $this->roomService->getCatalogFilters()[$type],
            default => [
                'rooms' => $this->roomService->getCatalogFilters(),
                'packages' => $this->packageService->getMobileFilters(),
                'showrooms' => $this->showroomService->getFilterOptions(),
            ],
        };

        return ApiResponse::success($data);
    }
}
