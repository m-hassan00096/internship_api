<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Vendor\StoreVendorRoleRequest;
use App\Http\Requests\V1\Vendor\UpdateVendorRoleRequest;
use App\Services\V1\Vendor\VendorRolePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VendorRoleController extends Controller
{
    public function __construct(
        private VendorRolePermissionService $roleService
    ) {}

    /**
     * عرض أدوار فريق المعرض مع عدد الأعضاء وشجرة الصلاحيات
     */
    public function index(Request $request): JsonResponse
    {
        $roles = $this->roleService->listRoles($request->user());

        return ApiResponse::success($roles);
    }

    /**
     * عرض شجرة الصلاحيات المتاحة عند إنشاء أو تعديل دور في المعرض
     */
    public function permissions(): JsonResponse
    {
        return ApiResponse::success([
            'modules' => $this->roleService->getAvailableModules(),
        ]);
    }

    /**
     * إنشاء دور مخصص جديد لفريق المعرض
     */
    public function store(StoreVendorRoleRequest $request): JsonResponse
    {
        $role = $this->roleService->createRole(
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            $role,
            __('vendor/team.messages.role_created'),
            HttpStatusCode::CREATED
        );
    }

    /**
     * تحديث بيانات أو صلاحيات دور في المعرض
     */
    public function update(UpdateVendorRoleRequest $request, int|string $role): JsonResponse
    {
        $roleData = $this->roleService->updateRole(
            $request->user(),
            $role,
            $request->validated()
        );

        return ApiResponse::success(
            $roleData,
            __('vendor/team.messages.role_updated')
        );
    }

    /**
     * حذف دور مخصص من فريق المعرض
     */
    public function destroy(Request $request, int|string $role): JsonResponse
    {
        $this->roleService->deleteRole($request->user(), $role);

        return ApiResponse::success(
            null,
            __('vendor/team.messages.role_deleted')
        );
    }
}
