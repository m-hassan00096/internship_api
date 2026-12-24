<?php

namespace App\Http\Resources\V1\Vendor;

use App\Enums\UserActive;
use App\Helpers\MediaUrl;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Lang;

/**
 * @mixin User
 */
class VendorTeamMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $this->roles->first();
        $roleLabelKey = $role ? 'vendor/team.default_roles.'.$role->name.'.label' : null;

        $avatarUrl = MediaUrl::from($this->avatar);

        $statusData = match ($this->user_active) {
            UserActive::ACTIVE => [
                'value' => UserActive::ACTIVE->value,
                'key' => 'active',
                'label' => __('vendor/team.status.active'),
            ],
            UserActive::PENDING_PASSWORD => [
                'value' => UserActive::PENDING_PASSWORD->value,
                'key' => 'pending',
                'label' => __('vendor/team.status.pending'),
            ],
            default => [
                'value' => UserActive::INACTIVE->value,
                'key' => 'blocked',
                'label' => __('vendor/team.status.blocked'),
            ],
        };

        return [
            'id' => $this->id,
            'name' => $this->name ?? '',
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar' => $avatarUrl,
            'isOwner' => $this->manager_id === null ? 1 : 0,
            'role' => $role ? [
                'id' => $role->id,
                'name' => $role->name,
                'label' => $roleLabelKey && Lang::has($roleLabelKey) ? __($roleLabelKey) : $role->name,
            ] : null,
            'status' => $statusData,
            'createdAt' => $this->created_at?->toIso8601String(),
            'createdAtFormatted' => $this->created_at?->format('Y-m-d h:i A'),
        ];
    }
}
