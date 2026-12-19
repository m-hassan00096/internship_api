<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Enums\UserScope;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\ChangeClientPasswordRequest;
use App\Http\Requests\V1\Client\UpdateClientProfileRequest;
use App\Http\Resources\V1\Client\ClientProfileResource;
use App\Models\User;
use App\Services\V1\Auth\AuthService;
use App\Services\V1\Client\ClientProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function __construct(
        private ClientProfileService $profileService,
        private AuthService $authService
    ) {}

    /**
     * Display the authenticated client's profile details.
     */
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(
            new ClientProfileResource($this->resolveClient($request))
        );
    }

    /**
     * Update personal details and optional avatar image.
     */
    public function update(UpdateClientProfileRequest $request): JsonResponse
    {
        $user = $this->profileService->updateProfile(
            $this->resolveClient($request),
            $request->validated()
        );

        return ApiResponse::success(
            new ClientProfileResource($user),
            __('client/profile.messages.updated')
        );
    }

    /**
     * Remove the authenticated client's avatar.
     */
    public function destroyAvatar(Request $request): JsonResponse
    {
        $user = $this->profileService->deleteAvatar($this->resolveClient($request));

        return ApiResponse::success(
            new ClientProfileResource($user),
            __('client/profile.messages.avatar_deleted')
        );
    }

    /**
     * Update password for clients who have password login enabled.
     */
    public function updatePassword(ChangeClientPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->profileService->updatePassword(
            $this->resolveClient($request),
            (string) $data['currentPassword'],
            (string) $data['newPassword']
        );

        return ApiResponse::success(
            null,
            __('client/profile.messages.password_updated')
        );
    }

    /**
     * Soft-delete the authenticated client's account and terminate the active session.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $this->resolveClient($request);

        $this->profileService->deleteAccount($user);

        if (Auth::guard('web')->check()) {
            $this->authService->logout(UserScope::CLIENT);
        }

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ApiResponse::success(
            null,
            __('client/profile.messages.account_deleted')
        );
    }

    /**
     * Retrieve the authenticated web client user instance.
     */
    private function resolveClient(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
