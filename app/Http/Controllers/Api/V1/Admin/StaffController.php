<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\DeleteAdminStaffRequest;
use App\Http\Requests\V1\Admin\ListAdminStaffRequest;
use App\Http\Requests\V1\Admin\StoreAdminStaffRequest;
use App\Http\Requests\V1\Admin\UpdateAdminStaffRequest;
use App\Http\Requests\V1\Admin\ViewAdminStaffRequest;
use App\Http\Resources\V1\Admin\AdminRoleResource;
use App\Http\Resources\V1\Admin\AdminStaffResource;
use App\Services\V1\Admin\AdminStaffService;
use Illuminate\Http\JsonResponse;

class StaffController extends Controller
{
    public function __construct(
        private AdminStaffService $staffService
    ) {}

    /**
     * Display paginated admin staff members with roles matrix and filters.
     */
    public function index(ListAdminStaffRequest $request): JsonResponse
    {
        $data = $this->staffService->getStaffList($request->validated());

        return ApiResponse::success($data);
    }

    /**
     * Display available admin roles with descriptions and permissions.
     */
    public function roles(): JsonResponse
    {
        $roles = $this->staffService->getRoles();

        return ApiResponse::success(AdminRoleResource::collection($roles));
    }

    /**
     * Store a newly created admin staff member.
     */
    public function store(StoreAdminStaffRequest $request): JsonResponse
    {
        $user = $this->staffService->createStaffMember($request->validated());

        return ApiResponse::success(
            new AdminStaffResource($user),
            __('admin/staff.messages.created'),
            HttpStatusCode::CREATED
        );
    }

    /**
     * Display the specified admin staff member.
     */
    public function show(ViewAdminStaffRequest $request, int|string $id): JsonResponse
    {
        $user = $this->staffService->getStaffMember($id);

        return ApiResponse::success(new AdminStaffResource($user));
    }

    /**
     * Update the specified admin staff member.
     */
    public function update(UpdateAdminStaffRequest $request, int|string $id): JsonResponse
    {
        $user = $this->staffService->updateStaffMember($id, $request->validated(), $request->user());

        return ApiResponse::success(
            new AdminStaffResource($user),
            __('admin/staff.messages.updated')
        );
    }

    /**
     * Remove the specified admin staff member.
     */
    public function destroy(DeleteAdminStaffRequest $request, int|string $id): JsonResponse
    {
        $this->staffService->deleteStaffMember($id, $request->user());

        return ApiResponse::success(
            null,
            __('admin/staff.messages.deleted')
        );
    }
}
