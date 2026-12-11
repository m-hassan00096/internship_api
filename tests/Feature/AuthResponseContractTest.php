<?php

namespace Tests\Feature;

use App\Enums\UserScope;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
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
        $user = User::factory()->create([
            'role' => $scope,
            'avatar' => 'https://example.com/avatar.png',
        ]);

        setPermissionsTeamId($scope === UserScope::VENDOR ? $user->id : 1);
        $role = Role::findOrCreate('Test '.$portal.' role', 'web');
        $user->assignRole($role);

        $this->postJson("/api/v1/{$portal}/auth/login", [
            'login' => $user->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', null)
            ->assertJsonPath('data.user.scope', $portal)
            ->assertJsonPath('data.user.avatar', 'https://example.com/avatar.png')
            ->assertJsonPath('data.role', $role->name);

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
            ->assertJsonMissingPath('data.user.role')
            ->assertJsonMissingPath('data.0')
            ->assertJsonMissingPath('data.role')
            ->assertJsonStructure(['data' => ['user' => ['avatar', 'phone', 'email'], 'token', 'tokenType']]);
    }
}
