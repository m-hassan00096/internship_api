<?php

namespace App\Http\Resources\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\Models\Role;

/**
 * @mixin Role
 */
class AdminRoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $name = is_array($this->resource) ? ($this->resource['name'] ?? '') : $this->name;
        $membersCount = is_array($this->resource)
            ? ($this->resource['membersCount'] ?? 0)
            : ($this->members_count ?? $this->users()->count());

        return [
            'name' => $name,
            'label' => __('admin/staff.roles.'.$name.'.label'),
            'description' => __('admin/staff.roles.'.$name.'.description'),
            'membersCount' => (int) $membersCount,
        ];
    }
}
