<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserScope;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\V1\Admin\AdminAuditLogService;
use App\Services\V1\Auth\AuthService;

class LoginController extends Controller
{
    public function __construct(
        private AuthService $authService,
        private AdminAuditLogService $auditLogService
    ) {}

    public function __invoke(LoginRequest $request)
    {
        $data = $request->validated();

        $user = $this->authService->login(
            $data['login'],
            $data['password'],
            UserScope::ADMIN
        );

        $user->forceFill(['last_login_at' => now()])->save();

        $request->session()->regenerate();

        setPermissionsTeamId(1);

        try {
            $this->auditLogService->record(
                actor: $user,
                module: 'auth',
                action: 'admin.auth.login',
                description: 'تسجيل دخول ناجح إلى لوحة الإدارة',
                auditable: $user,
                request: $request,
                isSensitive: false,
                statusCode: 200,
                targetRef: 'Auth: #'.$user->id
            );
        } catch (\Throwable) {
            // Never block admin login if audit logging fails.
        }

        return ApiResponse::success([
            'user' => new UserResource($user),
            'role' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ], __('auth.login_success'));
    }
}
