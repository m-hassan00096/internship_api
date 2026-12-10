<?php

namespace App\Services\V1\Client;

use App\Enums\HttpStatusCode;
use App\Exceptions\ClientProfileException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ClientProfileService
{
    /**
     * Update authenticated client personal details and optional avatar.
     *
     * @param  array{name: string, email?: ?string, avatar?: mixed}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $oldAvatar = null;
        $newAvatarPath = null;

        if (isset($data['avatar']) && $data['avatar'] instanceof UploadedFile) {
            $oldAvatar = $user->avatar;
            $newAvatarPath = $data['avatar']->store("avatars/clients/{$user->id}", 'public');
            $user->avatar = $newAvatarPath;
        }

        $user->name = trim((string) $data['name']);

        if (array_key_exists('email', $data)) {
            $email = $data['email'] !== null ? trim((string) $data['email']) : null;

            if ($email !== $user->email) {
                $user->email_verified_at = null;
            }

            $user->email = $email;
        }

        try {
            $user->save();
        } catch (\Throwable $e) {
            if ($newAvatarPath !== null) {
                Storage::disk('public')->delete($newAvatarPath);
            }

            throw $e;
        }

        if ($newAvatarPath !== null) {
            $this->deleteLocalAvatar($oldAvatar);
        }

        return $user->fresh();
    }

    /**
     * Remove the client's current avatar image.
     */
    public function deleteAvatar(User $user): User
    {
        $oldAvatar = $user->avatar;

        $user->avatar = null;
        $user->save();

        $this->deleteLocalAvatar($oldAvatar);

        return $user->fresh();
    }

    /**
     * Change password for clients with a phone/password account.
     *
     * @throws ClientProfileException
     * @throws ValidationException
     */
    public function updatePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! $user->hasUsablePassword()) {
            throw new ClientProfileException(
                __('client/profile.errors.password_change_not_allowed'),
                HttpStatusCode::FORBIDDEN
            );
        }

        if (! Hash::check($currentPassword, (string) $user->password)) {
            throw ValidationException::withMessages([
                'currentPassword' => [__('client/profile.errors.invalid_current_password')],
            ]);
        }

        $user->forceFill([
            'password' => $newPassword,
        ])->save();
    }

    /**
     * Soft-delete client account while releasing unique identifiers for future re-registration.
     */
    public function deleteAccount(User $user): void
    {
        $oldAvatar = $user->avatar;

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();

            $user->forceFill([
                'avatar' => null,
                'phone' => null,
                'email' => null,
                'google_id' => null,
                'remember_token' => null,
            ])->save();

            $user->delete();
        });

        $this->deleteLocalAvatar($oldAvatar);
    }

    /**
     * Delete a locally stored avatar on the public disk, skipping external URLs.
     */
    private function deleteLocalAvatar(?string $avatar): void
    {
        if ($avatar && ! str_starts_with($avatar, 'http')) {
            Storage::disk('public')->delete($avatar);
        }
    }
}
