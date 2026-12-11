<?php

namespace Tests\Feature;

use App\Enums\UserScope;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthResponseContractTest extends TestCase
{
    use RefreshDatabase;

    public static function webScopes(): array
    {
        return [
            'admin' => ['admin', UserScope::ADMIN],
            'vendor' => ['vendor', UserScope::VENDOR],
            'client' => ['client', UserScope::CLIENT],
        ];
    }

    #[DataProvider('webScopes')]
    public function test_web_login_returns_no_success_message(string $portal, UserScope $scope): void
    {
        $user = User::factory()->create(['role' => $scope]);

        $this->postJson("/api/v1/{$portal}/auth/login", [
            'login' => $user->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', null)
            ->assertJsonPath('data.user.scope', $portal);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_mobile_login_returns_no_success_message(): void
    {
        $user = User::factory()->create(['role' => UserScope::CLIENT]);

        $this->postJson('/api/v1/mobile/auth/login', [
            'login' => $user->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', null)
            ->assertJsonStructure(['data' => ['token']]);
    }
}
