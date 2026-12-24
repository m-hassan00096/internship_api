<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\UserActive;
use App\Helpers\MediaUrl;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class AdminUserDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->user_active instanceof UserActive
            ? $this->user_active
            : UserActive::tryFrom((int) $this->user_active);

        $authMethodValue = $this->google_id ? 'google' : 'phone_password';
        $authMethodLabel = $this->google_id ? 'Google' : 'Phone + Password';

        $statusLabel = match ($status) {
            UserActive::ACTIVE => __('admin/user.status_labels.active'),
            UserActive::BLOCKED => __('admin/user.status_labels.blocked'),
            default => __('admin/user.status_labels.inactive'),
        };

        $statusDescription = match ($status) {
            UserActive::ACTIVE => __('admin/user.status_descriptions.active'),
            UserActive::BLOCKED => __('admin/user.status_descriptions.blocked'),
            default => __('admin/user.status_descriptions.inactive'),
        };

        return [
            'id' => $this->id,
            'userRef' => sprintf('#USR-%04d', $this->id),
            'name' => $this->name ?? __('admin/user.anonymous_user'),
            'avatar' => MediaUrl::from($this->avatar),
            'phone' => $this->phone,
            'email' => $this->email,
            'authMethod' => [
                'value' => $authMethodValue,
                'label' => $authMethodLabel,
            ],
            'registeredAt' => $this->created_at?->format('d/m/Y'),
            'status' => [
                'value' => $status?->value ?? (int) $this->user_active,
                'label' => $statusLabel,
                'description' => $statusDescription,
                'isBlocked' => $status === UserActive::BLOCKED,
                'canBlock' => $status !== UserActive::BLOCKED,
            ],
        ];
    }
}
