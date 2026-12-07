<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\StoreHomeSpaceRequest;
use App\Http\Requests\V1\Client\UpdateHomeSpaceRequest;
use App\Http\Requests\V1\Client\UpdateMyHomePlanRequest;
use App\Models\User;
use App\Services\V1\Client\ClientMyHomeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyHomeController extends Controller
{
    public function __construct(
        private ClientMyHomeService $myHomeService
    ) {}

    /**
     * Display the authenticated client's My Home plan, budget calculations, spaces, and recommendations.
     */
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->myHomeService->getOverview($this->resolveClient($request))
        );
    }

    /**
     * Update the plan name and/or estimated budget.
     */
    public function update(UpdateMyHomePlanRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->myHomeService->updatePlan($this->resolveClient($request), $request->validated()),
            __('client/my_home.messages.plan_updated')
        );
    }

    /**
     * Add a new space to the client's My Home plan.
     */
    public function storeSpace(StoreHomeSpaceRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->myHomeService->addSpace($this->resolveClient($request), $request->validated()),
            __('client/my_home.messages.space_created')
        );
    }

    /**
     * Update a space's details or selected room.
     */
    public function updateSpace(UpdateHomeSpaceRequest $request, int $space): JsonResponse
    {
        return ApiResponse::success(
            $this->myHomeService->updateSpace($this->resolveClient($request), $space, $request->validated()),
            __('client/my_home.messages.space_updated')
        );
    }

    /**
     * Clear the assigned room from a space while keeping the space itself.
     */
    public function clearSpaceRoom(Request $request, int $space): JsonResponse
    {
        return ApiResponse::success(
            $this->myHomeService->clearSpaceRoom($this->resolveClient($request), $space),
            __('client/my_home.messages.space_room_removed')
        );
    }

    /**
     * Delete a space from the client's My Home plan.
     */
    public function destroySpace(Request $request, int $space): JsonResponse
    {
        return ApiResponse::success(
            $this->myHomeService->deleteSpace($this->resolveClient($request), $space),
            __('client/my_home.messages.space_deleted')
        );
    }

    /**
     * Retrieve the authenticated web client user instance.
     */
    private function resolveClient(Request $request): User
    {
        /** @var User $user */
        $user = $request->user('web');

        return $user;
    }
}
