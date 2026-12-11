<?php

namespace Tests\Feature;

use App\Enums\UserScope;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_client_profile_endpoints(): void
    {
        $this->getJson(route('client.profile.show'))->assertUnauthorized();
        $this->postJson(route('client.profile.update'), ['name' => 'Guest'])->assertUnauthorized();
        $this->deleteJson(route('client.profile.avatar.destroy'))->assertUnauthorized();
        $this->putJson(route('client.profile.password.update'), [
            'currentPassword' => 'password',
            'newPassword' => 'NewPass123!',
        ])->assertUnauthorized();
        $this->deleteJson(route('client.profile.destroy'))->assertUnauthorized();
    }

    public function test_non_client_user_cannot_access_client_profile(): void
    {
        $vendor = User::factory()->create([
            'role' => UserScope::VENDOR,
        ]);

        $this->actingAs($vendor, 'web')
            ->getJson(route('client.profile.show'))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_authenticated_client_can_fetch_profile(): void
    {
        Storage::fake('public');

        $client = User::factory()->create([
            'name' => 'كريم عبد المجيد',
            'phone' => '+201012345678',
            'email' => 'karim@example.com',
            'avatar' => 'avatars/clients/1/photo.png',
            'google_id' => null,
        ]);

        $this->actingAs($client, 'web')
            ->getJson(route('client.profile.show'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $client->id)
            ->assertJsonPath('data.name', 'كريم عبد المجيد')
            ->assertJsonPath('data.phone', '+201012345678')
            ->assertJsonPath('data.isPhoneVerified', 1)
            ->assertJsonPath('data.email', 'karim@example.com')
            ->assertJsonPath('data.isGoogleConnected', 0)
            ->assertJsonPath('data.canChangePassword', 1)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'avatar',
                    'phone',
                    'isPhoneVerified',
                    'email',
                    'isGoogleConnected',
                    'canChangePassword',
                ],
            ]);

        $googleClient = User::factory()->create([
            'phone' => null,
            'google_id' => 'google-sub-123',
            'avatar' => 'https://lh3.googleusercontent.com/avatar.jpg',
        ]);

        $this->actingAs($googleClient, 'web')
            ->getJson(route('client.profile.show'))
            ->assertOk()
            ->assertJsonPath('data.avatar', 'https://lh3.googleusercontent.com/avatar.jpg')
            ->assertJsonPath('data.isPhoneVerified', 0)
            ->assertJsonPath('data.isGoogleConnected', 1)
            ->assertJsonPath('data.canChangePassword', 0);
    }

    public function test_client_can_update_profile_upload_avatar_and_replace_previous_avatar(): void
    {
        Storage::fake('public');

        $otherClient = User::factory()->create([
            'email' => 'taken@example.com',
        ]);

        $client = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'avatar' => null,
        ]);

        $firstAvatar = UploadedFile::fake()->create('avatar.png', 100, 'image/png');

        $response = $this->actingAs($client, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->post(route('client.profile.update'), [
                'name' => 'كريم عبد المجيد',
                'email' => 'karim@example.com',
                'avatar' => $firstAvatar,
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'كريم عبد المجيد')
            ->assertJsonPath('data.email', 'karim@example.com');

        $client->refresh();
        $firstStoredPath = $client->avatar;

        $this->assertNotNull($firstStoredPath);
        Storage::disk('public')->assertExists($firstStoredPath);

        // Replacing with a second valid JPG deletes the previous local file
        $secondAvatar = UploadedFile::fake()->create('new.jpg', 100, 'image/jpeg');

        $this->actingAs($client, 'web')
            ->post(route('client.profile.update'), [
                'name' => 'كريم عبد المجيد',
                'email' => null,
                'avatar' => $secondAvatar,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.email', null);

        $client->refresh();
        $this->assertNotSame($firstStoredPath, $client->avatar);
        Storage::disk('public')->assertMissing($firstStoredPath);
        Storage::disk('public')->assertExists((string) $client->avatar);

        // Oversized avatar (> 4MB) or duplicate email fails validation
        $tooBigAvatar = UploadedFile::fake()->create('huge.jpg', 5000, 'image/jpeg');

        $this->actingAs($client, 'web')
            ->post(route('client.profile.update'), [
                'name' => 'كريم',
                'email' => $otherClient->email,
                'avatar' => $tooBigAvatar,
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonStructure(['success', 'message', 'errors' => ['email', 'avatar']]);
    }

    public function test_client_can_delete_avatar_without_affecting_other_fields(): void
    {
        Storage::fake('public');

        $client = User::factory()->create([
            'name' => 'Karim',
            'avatar' => UploadedFile::fake()->create('pic.png', 100, 'image/png')->store('avatars/clients/99', 'public'),
        ]);

        $storedPath = (string) $client->avatar;
        Storage::disk('public')->assertExists($storedPath);

        $this->actingAs($client, 'web')
            ->deleteJson(route('client.profile.avatar.destroy'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.avatar', null)
            ->assertJsonPath('data.name', 'Karim');

        Storage::disk('public')->assertMissing($storedPath);
        $this->assertNull($client->fresh()->avatar);
    }

    public function test_phone_password_client_can_change_password_without_confirmation(): void
    {
        $client = User::factory()->create([
            'phone' => '01099887766',
            'password' => 'oldpass123',
            'google_id' => null,
        ]);

        // Wrong current password -> 422
        $this->actingAs($client, 'web')
            ->putJson(route('client.profile.password.update'), [
                'currentPassword' => 'wrongpass',
                'newPassword' => 'NewPass123!',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['currentPassword']]);

        // Too short new password -> 422
        $this->actingAs($client, 'web')
            ->putJson(route('client.profile.password.update'), [
                'currentPassword' => 'oldpass123',
                'newPassword' => '1234567',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['newPassword']]);

        // Valid change with no confirmation field
        $this->actingAs($client, 'web')
            ->putJson(route('client.profile.password.update'), [
                'currentPassword' => 'oldpass123',
                'newPassword' => 'NewPass123!',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('NewPass123!', (string) $client->fresh()->password));
    }

    public function test_google_only_client_without_phone_cannot_change_password(): void
    {
        $googleClient = User::factory()->create([
            'phone' => null,
            'google_id' => 'google-only-999',
        ]);

        $this->actingAs($googleClient, 'web')
            ->putJson(route('client.profile.password.update'), [
                'currentPassword' => 'anything123',
                'newPassword' => 'NewPass123!',
            ])
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_client_can_soft_delete_account_and_re_register_with_same_identifiers(): void
    {
        Storage::fake('public');

        $avatarPath = UploadedFile::fake()->create('pic.jpg', 100, 'image/jpeg')->store('avatars/clients/5', 'public');

        $client = User::factory()->create([
            'name' => 'Karim',
            'phone' => '+201055556666',
            'email' => 'reusable@example.com',
            'google_id' => 'google-reusable-1',
            'avatar' => $avatarPath,
            'password' => 'secret123',
        ]);

        $client->createToken('test-token');

        $this->actingAs($client, 'web')
            ->deleteJson(route('client.profile.destroy'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertFalse(Auth::guard('web')->check());
        Storage::disk('public')->assertMissing($avatarPath);

        $deletedUser = User::withTrashed()->findOrFail($client->id);
        $this->assertNotNull($deletedUser->deleted_at);
        $this->assertNull($deletedUser->phone);
        $this->assertNull($deletedUser->email);
        $this->assertNull($deletedUser->google_id);
        $this->assertNull($deletedUser->avatar);
        $this->assertCount(0, $deletedUser->tokens);

        // Old login credentials no longer authenticate
        $this->postJson(route('login'), [
            'login' => '+201055556666',
            'password' => 'secret123',
        ])->assertUnauthorized();

        // User can cleanly register a fresh account using the exact same phone, email, and Google ID
        $newClient = User::factory()->create([
            'phone' => '+201055556666',
            'email' => 'reusable@example.com',
            'google_id' => 'google-reusable-1',
        ]);

        $this->assertNotSame($client->id, $newClient->id);
    }
}
