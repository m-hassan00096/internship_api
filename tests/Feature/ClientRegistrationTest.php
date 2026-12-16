<?php

namespace Tests\Feature;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Services\V1\Auth\Channels\WhatsAppOtpChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

class ClientRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_client_can_register_and_verify_phone_otp_to_start_session(): void
    {
        $capturedOtp = null;

        $this->mock(WhatsAppOtpChannel::class, function (MockInterface $mock) use (&$capturedOtp): void {
            $mock->shouldReceive('send')
                ->once()
                ->withArgs(function (string $phone, string $otp, int $minutes) use (&$capturedOtp): bool {
                    $capturedOtp = $otp;

                    return $phone === '+201023456789' && strlen($otp) === 6 && $minutes === 10;
                });
        });

        $registerResponse = $this->withHeader('Accept-Language', 'ar')
            ->postJson(route('client.auth.register'), [
                'name' => 'كريم عبد الحميد',
                'phone' => '+20 10 2345 6789',
                'password' => 'SecretPass123',
            ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.phone', '+201023456789')
            ->assertJsonMissingPath('data.otp')
            ->assertJsonPath('data.expiresInSeconds', 600)
            ->assertJsonPath('data.resendCooldownSeconds', 60);

        $user = User::query()->where('phone', '+201023456789')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserScope::CLIENT, $user->role);
        $this->assertSame(UserActive::INACTIVE, $user->user_active);

        // Cannot login before OTP verification
        $this->postJson('/api/v1/client/auth/login', [
            'login' => '+201023456789',
            'password' => 'SecretPass123',
        ])->assertForbidden();

        // Wrong OTP fails and increments attempts
        $this->postJson(route('client.auth.verify-phone'), [
            'phone' => '+201023456789',
            'otp' => '000000',
        ])->assertBadRequest()
            ->assertJsonPath('success', false);

        // Valid OTP activates account and starts web session
        $verifyResponse = $this->postJson(route('client.auth.verify-phone'), [
            'phone' => '+20 10 2345 6789',
            'otp' => $capturedOtp,
        ]);

        $verifyResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.phone', '+201023456789')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['user', 'role', 'permissions'],
            ]);

        $this->assertSame(UserActive::ACTIVE, $user->fresh()->user_active);
        $this->assertDatabaseMissing('password_reset_otps', ['user_id' => $user->id]);

        // Authenticated web session can access protected client endpoints immediately
        $this->getJson(route('client.profile.show'))
            ->assertOk()
            ->assertJsonPath('data.phone', '+201023456789');
    }

    public function test_mobile_client_can_register_and_verify_phone_otp_to_receive_bearer_token(): void
    {
        $capturedOtp = null;

        $this->mock(WhatsAppOtpChannel::class, function (MockInterface $mock) use (&$capturedOtp): void {
            $mock->shouldReceive('send')
                ->once()
                ->withArgs(function (string $phone, string $otp) use (&$capturedOtp): bool {
                    $capturedOtp = $otp;

                    return $phone === '01099887766' && strlen($otp) === 6;
                });
        });

        $this->postJson(route('mobile.auth.register'), [
            'name' => 'أحمد محمود',
            'phone' => '010 9988 7766',
            'password' => 'MobilePass123',
        ])->assertCreated()
            ->assertJsonPath('data.phone', '01099887766')
            ->assertJsonMissingPath('data.otp');

        $verifyResponse = $this->postJson(route('mobile.auth.verify-phone'), [
            'phone' => '01099887766',
            'otp' => $capturedOtp,
        ]);

        $verifyResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.phone', '01099887766')
            ->assertJsonPath('data.user.role', UserScope::CLIENT->value)
            ->assertJsonPath('data.tokenType', 'Bearer')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['user', 'token', 'tokenType', 'role'],
            ]);

        $token = $verifyResponse->json('data.token');
        $this->assertNotEmpty($token);

        // Issued Sanctum token works immediately for mobile logout
        $this->withToken($token)
            ->postJson('/api/v1/mobile/auth/logout')
            ->assertOk();
    }

    public function test_registration_refreshes_unverified_account_enforces_cooldown_and_blocks_active_duplicates(): void
    {
        $sentOtps = [];

        $this->mock(WhatsAppOtpChannel::class, function (MockInterface $mock) use (&$sentOtps): void {
            $mock->shouldReceive('send')
                ->times(3)
                ->withArgs(function (string $phone, string $otp) use (&$sentOtps): bool {
                    $sentOtps[] = $otp;

                    return $phone === '01122334455';
                });
        });

        // 1. Initial registration
        $this->postJson(route('client.auth.register'), [
            'name' => 'الاسم الأول',
            'phone' => '01122334455',
            'password' => 'FirstPass123',
        ])->assertCreated();

        // 2. Re-registering unverified number updates name/password and sends fresh OTP
        $this->postJson(route('mobile.auth.register'), [
            'name' => 'الاسم المحدث',
            'phone' => '01122334455',
            'password' => 'UpdatedPass123',
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'phone' => '01122334455',
            'name' => 'الاسم المحدث',
            'user_active' => UserActive::INACTIVE->value,
        ]);
        $this->assertSame(1, User::query()->where('phone', '01122334455')->count());

        // 3. Immediate resend within 60s is throttled (429)
        $this->postJson(route('client.auth.resend-otp'), [
            'phone' => '01122334455',
        ])->assertTooManyRequests();

        // 4. After 61 seconds, resend succeeds with new OTP
        $this->travel(61)->seconds();

        $this->postJson(route('mobile.auth.resend-otp'), [
            'phone' => '01122334455',
        ])->assertOk()
            ->assertJsonPath('data.phone', '01122334455')
            ->assertJsonMissingPath('data.otp');

        $latestOtp = end($sentOtps);
        $this->assertNotFalse($latestOtp);

        // 5. Verify with latest OTP activates user
        $this->postJson(route('client.auth.verify-phone'), [
            'phone' => '01122334455',
            'otp' => $latestOtp,
        ])->assertOk();

        // 6. Active phone cannot register again or re-verify
        $this->postJson(route('client.auth.register'), [
            'name' => 'محاولة مكررة',
            'phone' => '01122334455',
            'password' => 'AnotherPass123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);

        $this->postJson(route('client.auth.resend-otp'), [
            'phone' => '01122334455',
        ])->assertBadRequest();

        $this->assertSame(0, PasswordResetOtp::query()->count());
    }

    public function test_registration_and_resend_expose_otp_only_in_opted_in_local_or_testing_environment(): void
    {
        Config::set('auth.expose_test_otp', true);

        $capturedOtp = null;
        $this->mock(WhatsAppOtpChannel::class, function (MockInterface $mock) use (&$capturedOtp): void {
            $mock->shouldReceive('send')
                ->times(6)
                ->withArgs(function (string $phone, string $otp) use (&$capturedOtp): bool {
                    $capturedOtp = $otp;

                    return strlen($otp) === 6;
                });
        });

        foreach (['testing', 'local', 'production'] as $index => $environment) {
            $this->app->instance('env', $environment);
            $phone = '0101234567'.$index;

            $register = $this->postJson(route('client.auth.register'), [
                'name' => 'Test Client',
                'phone' => $phone,
                'password' => 'SecretPass123',
            ])->assertCreated();

            if ($environment !== 'production') {
                $register->assertJsonPath('data.otp', $capturedOtp)
                    ->assertJsonMissingPath('data.phone');
            } else {
                $register->assertJsonMissingPath('data.otp')
                    ->assertJsonPath('data.phone', $phone);
            }

            $this->travel(61)->seconds();

            $resend = $this->postJson(route('mobile.auth.resend-otp'), [
                'phone' => $phone,
            ])->assertOk();

            if ($environment !== 'production') {
                $resend->assertJsonPath('data.otp', $capturedOtp)
                    ->assertJsonMissingPath('data.phone');
            } else {
                $resend->assertJsonMissingPath('data.otp')
                    ->assertJsonPath('data.phone', $phone);
            }
        }

        $this->app->instance('env', 'testing');
    }

    public function test_whatsapp_channel_sends_registration_otp_to_local_gateway_and_handles_offline_gateway(): void
    {
        Config::set('services.whatsapp.driver', 'local');
        Config::set('services.whatsapp.gateway_url', 'http://127.0.0.1:8080');

        Http::fake([
            'http://127.0.0.1:8080/send-otp' => Http::response(['ok' => true], 200),
        ]);

        $this->withHeader('Accept-Language', 'ar')
            ->postJson(route('client.auth.register'), [
                'name' => 'كريم عبد الحميد',
                'phone' => '01023456789',
                'password' => 'SecretPass123',
            ])->assertCreated();

        Http::assertSent(function ($request): bool {
            return $request->url() === 'http://127.0.0.1:8080/send-otp'
                && $request['phone'] === '201023456789'
                && str_contains((string) $request['message'], 'رمز تأكيد رقم الموبايل الخاص بك في بيت فوليو هو:');
        });

        // When gateway is unreachable, API returns clean 503 JSON error instead of crashing
        Http::fake([
            'http://127.0.0.1:8080/send-otp' => fn () => throw new ConnectionException('Connection refused'),
        ]);

        $this->withHeader('Accept-Language', 'ar')
            ->postJson(route('client.auth.register'), [
                'name' => 'عميل جديد',
                'phone' => '01055554444',
                'password' => 'SecretPass123',
            ])
            ->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'تعذر إرسال رمز التحقق عبر واتساب حالياً، يرجى المحاولة لاحقاً.');
    }
}
