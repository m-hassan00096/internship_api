<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\UpdateCommercialLimitsRequest;
use App\Http\Resources\V1\Admin\AdminShowroomContractsResource;
use App\Services\V1\Admin\AdminCommercialAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommercialAccountController extends Controller
{
    public function __construct(
        private AdminCommercialAccountService $accountService
    ) {}

    /**
     * List showroom commercial accounts with contract limits, usage, and KPIs.
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->accountService->listAccounts($request->only([
            'search',
            'contractStatus',
            'limitStatus',
            'perPage',
            'page',
        ]));

        $paginator = $result['paginator'];

        return ApiResponse::success([
            'kpis' => $result['kpis'],
            'filters' => $result['filters'],
            'items' => AdminShowroomContractsResource::collection($paginator->items()),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Update room and package limits on a showroom's active commercial contract.
     */
    public function updateLimits(UpdateCommercialLimitsRequest $request, int|string $id): JsonResponse
    {
        $validated = $request->validated();

        $showroom = $this->accountService->updateLimits(
            $id,
            (int) $validated['maxRooms'],
            (int) $validated['maxPackages']
        );

        return ApiResponse::success(
            new AdminShowroomContractsResource($showroom),
            __('admin/showroom.messages.limits_updated')
        );
    }
}
