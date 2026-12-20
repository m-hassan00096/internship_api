<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Mobile\GoogleLoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\V1\Auth\GoogleAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleAuthClientController extends Controller
{
    public function __construct(
        private readonly GoogleAuthService $googleAuthService
    ) {}

    /**
     * Redirect client to Google OAuth or return authorization URL.
     */
    public function redirect(Request $request): JsonResponse|RedirectResponse
    {
        $targetUrl = $this->googleAuthService->getWebRedirectUrl();

        if ($request->wantsJson()) {
            return ApiResponse::success([
                'url' => $targetUrl,
            ]);
        }

        return redirect()->away($targetUrl);
    }

    /**
     * Authenticate a web client directly using a Google ID token and start a web session.
     */
    public function loginWithToken(GoogleLoginRequest $request): JsonResponse
    {
        $user = $this->googleAuthService->handleWebTokenLogin(
            $request->validated('idToken')
        );

        return $this->respondAuthenticatedClient($request, $user);
    }

    /**
     * Handle Google OAuth callback for web client.
     */
    public function callback(Request $request): JsonResponse
    {
        $user = $this->googleAuthService->handleWebCallback();

        return $this->respondAuthenticatedClient($request, $user);
    }

    private function respondAuthenticatedClient(Request $request, User $user): JsonResponse
    {
        $request->session()->regenerate();

        setPermissionsTeamId(1);

        return ApiResponse::success([
            'user' => new UserResource($user),
            'role' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ], __('auth.login_success'), HttpStatusCode::OK);
    }
}
