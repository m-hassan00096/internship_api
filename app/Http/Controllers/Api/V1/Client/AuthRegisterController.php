<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\ClientRegisterRequest;
use App\Http\Requests\V1\Auth\ResendPhoneOtpRequest;
use App\Http\Requests\V1\Auth\VerifyPhoneOtpRequest;
use App\Http\Resources\UserResource;
use App\Services\V1\Auth\ClientRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthRegisterController extends Controller
{
    public function __construct(
        private ClientRegistrationService $registrationService
    ) {}

    /**
     * Register a new client account and send a 6-digit WhatsApp verification OTP.
     */
    public function register(ClientRegisterRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->registrationService->register($request->validated()),
            __('auth.registration.otp_sent'),
            HttpStatusCode::CREATED
        );
    }

    /**
     * Verify the client's phone OTP, activate the account, and start a web session.
     */
    public function verifyPhone(VerifyPhoneOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $this->registrationService->verifyPhone($validated['phone'], $validated['otp']);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        setPermissionsTeamId(1);

        return ApiResponse::success([
            'user' => new UserResource($user),
            'role' => $user->getRoleNames()->first() ?? '',
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ], null);
    }

    /**
     * Resend a fresh 6-digit phone verification OTP.
     */
    public function resendOtp(ResendPhoneOtpRequest $request): JsonResponse
    {
        $this->registrationService->resendOtp($request->validated()['phone']);

        return ApiResponse::success(
            null,
            __('auth.registration.otp_resent')
        );
    }
}
