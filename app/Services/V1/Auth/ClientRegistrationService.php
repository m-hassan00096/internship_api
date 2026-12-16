<?php

namespace App\Services\V1\Auth;

use App\Enums\HttpStatusCode;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Exceptions\AccountInactiveException;
use App\Exceptions\ClientRegistrationException;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Services\V1\Auth\Channels\WhatsAppOtpChannel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ClientRegistrationService
{
    public const OTP_TTL_MINUTES = 10;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    public function __construct(
        private WhatsAppOtpChannel $whatsAppChannel
    ) {}

    public static function normalizePhone(string $phone): string
    {
        return (string) preg_replace('/[\s\-()]+/', '', trim($phone));
    }

    /**
     * Register a client account (or refresh an unverified one) and send a 6-digit WhatsApp OTP.
     *
     * @param  array{name: string, phone: string, password: string}  $data
     * @return array{phone?: string, expiresInSeconds: int, resendCooldownSeconds: int, otp?: string}
     *
     * @throws ValidationException
     * @throws ClientRegistrationException
     */
    public function register(array $data): array
    {
        $phone = self::normalizePhone($data['phone']);
        $name = trim($data['name']);
        $password = $data['password'];

        $existingUser = User::query()->where('phone', $phone)->first();

        if ($existingUser) {
            $role = $existingUser->role instanceof UserScope
                ? $existingUser->role
                : UserScope::tryFrom((int) $existingUser->role);

            $status = $existingUser->user_active instanceof UserActive
                ? $existingUser->user_active
                : (UserActive::tryFrom((int) $existingUser->user_active) ?? UserActive::INACTIVE);

            if ($role !== UserScope::CLIENT || $status !== UserActive::INACTIVE) {
                throw ValidationException::withMessages([
                    'phone' => [__('auth.registration.phone_taken')],
                ]);
            }

            $existingUser->name = $name;
            $existingUser->password = $password;
            $existingUser->save();

            $user = $existingUser;
        } else {
            $user = User::query()->create([
                'name' => $name,
                'phone' => $phone,
                'role' => UserScope::CLIENT,
                'user_active' => UserActive::INACTIVE,
                'password' => $password,
            ]);
        }

        $otp = $this->dispatchVerificationOtp($user, $phone, enforceCooldown: false);

        return $this->otpResponse($phone, $otp);
    }

    /**
     * Verify a 6-digit WhatsApp OTP and activate the client account.
     *
     * @throws ClientRegistrationException
     * @throws AccountInactiveException
     */
    public function verifyPhone(string $phone, string $otp): User
    {
        $normalizedPhone = self::normalizePhone($phone);

        $user = User::query()
            ->where('phone', $normalizedPhone)
            ->where('role', UserScope::CLIENT->value)
            ->first();

        if (! $user) {
            throw new ClientRegistrationException(
                __('auth.registration.user_not_found'),
                HttpStatusCode::NOT_FOUND
            );
        }

        $status = $user->user_active instanceof UserActive
            ? $user->user_active
            : (UserActive::tryFrom((int) $user->user_active) ?? UserActive::INACTIVE);

        if ($status === UserActive::BLOCKED) {
            throw new AccountInactiveException($status->message());
        }

        if ($status === UserActive::ACTIVE) {
            throw new ClientRegistrationException(
                __('auth.registration.already_verified'),
                HttpStatusCode::BAD_REQUEST
            );
        }

        $errorKey = DB::transaction(function () use ($user, $otp): ?string {
            $record = PasswordResetOtp::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $record || ! $record->otp_hash || $record->expires_at->isPast()) {
                return 'expired';
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                return 'max_attempts';
            }

            if (! Hash::check($otp, $record->otp_hash)) {
                $record->increment('attempts');

                if ($record->attempts >= self::MAX_ATTEMPTS) {
                    return 'max_attempts';
                }

                return 'invalid_otp';
            }

            $record->delete();

            $user->forceFill([
                'user_active' => UserActive::ACTIVE,
                'last_login_at' => now(),
            ])->save();

            return null;
        });

        if ($errorKey !== null) {
            throw new ClientRegistrationException(
                __('auth.password_reset.'.$errorKey),
                HttpStatusCode::BAD_REQUEST
            );
        }

        return $user->fresh();
    }

    /**
     * Resend a fresh 6-digit verification OTP to an unverified client account.
     *
     * @return array{phone?: string, expiresInSeconds: int, resendCooldownSeconds: int, otp?: string}
     *
     * @throws ClientRegistrationException
     */
    public function resendOtp(string $phone): array
    {
        $normalizedPhone = self::normalizePhone($phone);

        $user = User::query()
            ->where('phone', $normalizedPhone)
            ->where('role', UserScope::CLIENT->value)
            ->first();

        if (! $user) {
            throw new ClientRegistrationException(
                __('auth.registration.user_not_found'),
                HttpStatusCode::NOT_FOUND
            );
        }

        $status = $user->user_active instanceof UserActive
            ? $user->user_active
            : (UserActive::tryFrom((int) $user->user_active) ?? UserActive::INACTIVE);

        if ($status !== UserActive::INACTIVE) {
            throw new ClientRegistrationException(
                __('auth.registration.already_verified'),
                HttpStatusCode::BAD_REQUEST
            );
        }

        $otp = $this->dispatchVerificationOtp($user, $normalizedPhone, enforceCooldown: true);

        return $this->otpResponse($normalizedPhone, $otp);
    }

    /**
     * @return array{phone?: string, expiresInSeconds: int, resendCooldownSeconds: int, otp?: string}
     */
    private function otpResponse(string $phone, string $otp): array
    {
        $response = [
            'phone' => $phone,
            'expiresInSeconds' => self::OTP_TTL_MINUTES * 60,
            'resendCooldownSeconds' => self::RESEND_COOLDOWN_SECONDS,
        ];

        if (app()->environment('local', 'testing') && config('auth.expose_test_otp') === true) {
            unset($response['phone']);
            $response['otp'] = $otp;
        }

        return $response;
    }

    /**
     * @throws ClientRegistrationException
     */
    private function dispatchVerificationOtp(User $user, string $phone, bool $enforceCooldown): string
    {
        $result = DB::transaction(function () use ($user, $phone, $enforceCooldown): array {
            $existing = PasswordResetOtp::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($enforceCooldown && $existing) {
                $cooldownEndsAt = $existing->sent_at->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

                if ($cooldownEndsAt->isFuture()) {
                    return ['throttled' => max(1, (int) ceil(now()->diffInSeconds($cooldownEndsAt, false)))];
                }
            }

            $otp = (string) random_int(100000, 999999);

            PasswordResetOtp::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'identifier' => $phone,
                    'channel' => 'whatsapp',
                    'otp_hash' => Hash::make($otp),
                    'reset_token_hash' => null,
                    'attempts' => 0,
                    'sent_at' => now(),
                    'verified_at' => null,
                    'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                ]
            );

            $this->whatsAppChannel->send(
                $phone,
                $otp,
                self::OTP_TTL_MINUTES,
                'auth.registration.whatsapp_otp_message'
            );

            return ['otp' => $otp];
        });

        if (isset($result['throttled'])) {
            throw new ClientRegistrationException(
                __('auth.password_reset.throttled', ['seconds' => $result['throttled']]),
                HttpStatusCode::TOO_MANY_REQUESTS
            );
        }

        return (string) $result['otp'];
    }
}
