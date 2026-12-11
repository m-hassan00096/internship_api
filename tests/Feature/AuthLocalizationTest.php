<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public static function authValidationEndpoints(): array
    {
        $endpoints = [];

        foreach (['admin', 'vendor', 'client', 'mobile'] as $portal) {
            foreach (['login', 'forgot-password', 'send-otp', 'verify-otp', 'reset-password'] as $action) {
                $endpoints["{$portal}.{$action}"] = ["/api/v1/{$portal}/auth/{$action}"];
            }
        }

        foreach (['client', 'mobile'] as $portal) {
            foreach (['register', 'verify-phone', 'resend-otp'] as $action) {
                $endpoints["{$portal}.{$action}"] = ["/api/v1/{$portal}/auth/{$action}"];
            }
        }

        $endpoints['vendor.registrations'] = ['/api/v1/vendor/auth/registrations'];
        $endpoints['vendor.set-password'] = ['/api/v1/vendor/auth/set-password'];
        $endpoints['mobile.google'] = ['/api/v1/mobile/auth/google'];

        return $endpoints;
    }

    #[DataProvider('authValidationEndpoints')]
    public function test_auth_validation_returns_arabic_messages(string $endpoint): void
    {
        $response = $this->withHeader('Accept-Language', 'ar')
            ->postJson($endpoint, []);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertMatchesRegularExpression('/\p{Arabic}/u', $response->json('message'));
    }

    public function test_google_token_validation_uses_a_localized_field_name(): void
    {
        $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/mobile/auth/google', [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'حقل رمز التحقق من جوجل مطلوب.');

        $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/mobile/auth/google', [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The Google verification token field is required.');
    }

    public function test_account_status_validation_uses_a_localized_field_name(): void
    {
        app()->setLocale('ar');

        $validator = Validator::make(
            ['userActive' => 'invalid'],
            ['userActive' => 'in:active,inactive,blocked,0,1,2,3']
        );

        $this->assertSame('القيمة المحددة في حقل حالة الحساب غير صالحة.', $validator->errors()->first('userActive'));
    }

    public function test_auth_language_catalogs_have_matching_arabic_and_english_keys(): void
    {
        foreach (['auth.php', 'validation.php', 'passwords.php', 'vendor/registration.php', 'client/profile.php', 'admin/staff.php', 'vendor/team.php'] as $file) {
            $arabic = Arr::dot(require lang_path("ar/{$file}"));
            $english = Arr::dot(require lang_path("en/{$file}"));

            $this->assertSame([], array_diff_key($english, $arabic), "Missing Arabic keys in {$file}");
            $this->assertSame([], array_diff_key($arabic, $english), "Missing English keys in {$file}");
        }
    }
}
