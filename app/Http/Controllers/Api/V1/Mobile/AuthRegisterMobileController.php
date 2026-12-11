<?php

namespace App\Http\Controllers\Api\V1\Mobile;

use App\Enums\HttpStatusCode;
use App\Enums\UserScope;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\ClientRegisterRequest;
use App\Http\Requests\V1\Auth\ResendPhoneOtpRequest;
use App\Http\Requests\V1\Auth\VerifyPhoneOtpRequest;
use App\Services\V1\Auth\ClientRegistrationService;
use Illuminate\Http\JsonResponse;

class AuthRegisterMobileController extends Controller
{
    public function __construct(
        private ClientRegistrationService $registrationService
    ) {}

    /**
     * Register a new mobile client account and send a 6-digit WhatsApp verification OTP.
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
     * Verify the mobile client's phone OTP, activate the account, and issue a Sanctum Bearer token.
     */
    public function verifyPhone(VerifyPhoneOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $this->registrationService->verifyPhone($validated['phone'], $validated['otp']);

        $token = $user->createToken('mobile-client')->plainTextToken;

        setPermissionsTeamId(1);

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->avatar,
                'phone' => $user->phone,
                'email' => $user->email,
                'role' => UserScope::CLIENT->value,
            ],
            'token' => $token,
            'tokenType' => 'Bearer',
            'role' => $user->getRoleNames()->first() ?? '',
        ], null);
    }

    /**
     * Resend a fresh 6-digit phone verification OTP.
     */
    public function resendOtp(ResendPhoneOtpRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->registrationService->resendOtp($request->validated()['phone']),
            __('auth.registration.otp_resent')
        );
    }
}
