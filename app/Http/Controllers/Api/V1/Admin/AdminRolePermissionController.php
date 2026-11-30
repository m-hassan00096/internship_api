<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserScope;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\UpdateRolePermissionsRequest;
use App\Services\V1\Admin\AdminRolePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRolePermissionController extends Controller
{
    public function __construct(
        private AdminRolePermissionService $rolePermissionService
    ) {}

    /**
     * Display the specified role permissions grouped into 10 modules.
     */
    public function show(Request $request, string|int $role): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            abort(403, __('auth.forbidden'));
        }

        $data = $this->rolePermissionService->getRolePermissions($role);

        return ApiResponse::success($data);
    }

    /**
     * Update permissions for the specified role.
     */
    public function update(UpdateRolePermissionsRequest $request, string|int $role): JsonResponse
    {
        $data = $this->rolePermissionService->updateRolePermissions(
            $role,
            $request->validated('permissions')
        );

        return ApiResponse::success(
            $data,
            __('admin/roles.messages.updated')
        );
    }
}
