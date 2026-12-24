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
class AdminStaffResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $this->roles->first();

        $roleData = $role ? [
            'name' => $role->name,
            'label' => __('admin/staff.roles.'.$role->name.'.label'),
            'description' => __('admin/staff.roles.'.$role->name.'.description'),
        ] : null;

        $statusData = match ($this->user_active) {
            UserActive::ACTIVE => [
                'value' => 1,
                'key' => 'active',
                'label' => __('admin/staff.status.active'),
            ],
            UserActive::BLOCKED => [
                'value' => 0,
                'key' => 'blocked',
                'label' => __('admin/staff.status.blocked'),
            ],
            default => [
                'value' => 0,
                'key' => 'inactive',
                'label' => __('admin/staff.status.inactive'),
            ],
        };

        return [
            'id' => $this->id,
            'name' => $this->name ?? '',
            'email' => $this->email,
            'avatar' => MediaUrl::from($this->avatar),
            'role' => $roleData,
            'status' => $statusData,
            'lastLoginAt' => $this->last_login_at?->format('Y-m-d h:i A'),
            'createdAt' => $this->created_at?->toDateString(),
        ];
    }
}
