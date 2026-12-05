<?php

namespace App\Services\V1\Vendor;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Exceptions\ShowroomLimitExceededException;
use App\Http\Resources\V1\Vendor\VendorTeamMemberResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class VendorTeamService
{
    public const MAX_TEAM_MEMBERS = 10;

    public function __construct(
        private VendorRolePermissionService $roleService
    ) {}

    /**
     * Get paginated vendor showroom team members with quota and filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getTeamList(User $user, array $filters = []): array
    {
        $ownerId = $this->roleService->resolveOwnerId($user);
        $this->roleService->ensureDefaultTeamRoles($ownerId);

        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);

            $baseQuery = User::query()
                ->where('role', UserScope::VENDOR)
                ->where(function (Builder $q) use ($ownerId): void {
                    $q->where('id', $ownerId)
                        ->orWhere('manager_id', $ownerId);
                });

            $usedCount = (clone $baseQuery)->count();

            $query = (clone $baseQuery)->with('roles');

            if (! empty($filters['search'])) {
                $search = trim((string) $filters['search']);
                $query->where(function (Builder $q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            if (isset($filters['role']) && $filters['role'] !== '' && $filters['role'] !== 'all') {
                $roleIdentifier = $filters['role'];
                $query->whereHas('roles', function (Builder $q) use ($roleIdentifier, $ownerId): void {
                    $q->where('roles.team_id', $ownerId);
                    if (is_numeric($roleIdentifier)) {
                        $q->where('roles.id', (int) $roleIdentifier);
                    } else {
                        $q->where('roles.name', (string) $roleIdentifier);
                    }
                });
            }

            if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== 'all') {
                $status = strtolower((string) $filters['status']);
                if ($status === 'active' || $status === (string) UserActive::ACTIVE->value) {
                    $query->where('user_active', UserActive::ACTIVE);
                } elseif ($status === 'pending' || $status === (string) UserActive::PENDING_PASSWORD->value) {
                    $query->where('user_active', UserActive::PENDING_PASSWORD);
                } elseif ($status === 'blocked' || $status === 'inactive' || $status === (string) UserActive::BLOCKED->value || $status === (string) UserActive::INACTIVE->value) {
                    $query->whereIn('user_active', [UserActive::BLOCKED, UserActive::INACTIVE]);
                }
            }

            $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$ownerId])
                ->orderByDesc('created_at')
                ->orderByDesc('id');

            $perPage = (int) ($filters['perPage'] ?? 8);
            $paginator = $query->paginate($perPage);

            return [
                'quota' => [
                    'used' => $usedCount,
                    'max' => self::MAX_TEAM_MEMBERS,
                    'remaining' => max(0, self::MAX_TEAM_MEMBERS - $usedCount),
                ],
                'items' => VendorTeamMemberResource::collection($paginator->items()),
                'pagination' => [
                    'currentPage' => $paginator->currentPage(),
                    'lastPage' => $paginator->lastPage(),
                    'perPage' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ];
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Add / invite a new member to the vendor showroom team.
     *
     * @param  array<string, mixed>  $data
     */
    public function createMember(User $user, array $data): User
    {
        $ownerId = $this->roleService->resolveOwnerId($user);
        $this->roleService->ensureDefaultTeamRoles($ownerId);

        $currentCount = User::where('role', UserScope::VENDOR)
            ->where(function (Builder $q) use ($ownerId): void {
                $q->where('id', $ownerId)
                    ->orWhere('manager_id', $ownerId);
            })
            ->count();

        if ($currentCount >= self::MAX_TEAM_MEMBERS) {
            throw new ShowroomLimitExceededException(__('vendor/team.errors.team_limit_reached'));
        }

        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);

            $role = $this->roleService->findTeamRole($ownerId, $data['role']);
            if ($role->name === VendorRolePermissionService::PROTECTED_ROLE) {
                throw ValidationException::withMessages([
                    'role' => __('vendor/team.errors.cannot_assign_owner_role'),
                ]);
            }

            $avatarPath = null;
            if (isset($data['avatar']) && $data['avatar'] instanceof UploadedFile) {
                $avatarPath = $data['avatar']->store('avatars/vendor/'.$ownerId, 'public');
            }

            $status = $this->resolveStatus($data['status'] ?? (! empty($data['password']) ? 'active' : 'pending'));
            $plainPassword = ! empty($data['password']) ? (string) $data['password'] : Str::random(16);

            $member = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'avatar' => $avatarPath,
                'password' => Hash::make($plainPassword),
                'role' => UserScope::VENDOR,
                'manager_id' => $ownerId,
                'user_active' => $status,
                'email_verified_at' => now(),
            ]);

            $member->syncRoles([$role]);

            return $member->load('roles');
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Update an existing showroom team member.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMember(User $user, int $memberId, array $data): User
    {
        $ownerId = $this->roleService->resolveOwnerId($user);
        $this->roleService->ensureDefaultTeamRoles($ownerId);

        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);
            $member = $this->findTeamMember($ownerId, $memberId);
            $isOwner = $member->id === $ownerId;

            if (array_key_exists('status', $data)) {
                $newStatus = $this->resolveStatus($data['status']);

                if ($isOwner && $newStatus !== UserActive::ACTIVE) {
                    throw ValidationException::withMessages([
                        'status' => __('vendor/team.errors.cannot_change_owner'),
                    ]);
                }

                if ($member->id === $user->id && $newStatus !== UserActive::ACTIVE) {
                    throw ValidationException::withMessages([
                        'status' => __('vendor/team.errors.cannot_block_self'),
                    ]);
                }

                $member->user_active = $newStatus;
            }

            if (array_key_exists('role', $data)) {
                $newRole = $this->roleService->findTeamRole($ownerId, $data['role']);

                if ($isOwner && $newRole->name !== VendorRolePermissionService::PROTECTED_ROLE) {
                    throw ValidationException::withMessages([
                        'role' => __('vendor/team.errors.cannot_change_owner'),
                    ]);
                }

                if (! $isOwner && $newRole->name === VendorRolePermissionService::PROTECTED_ROLE) {
                    throw ValidationException::withMessages([
                        'role' => __('vendor/team.errors.cannot_assign_owner_role'),
                    ]);
                }

                $member->syncRoles([$newRole]);
            }

            if (array_key_exists('name', $data)) {
                $member->name = $data['name'];
            }

            if (array_key_exists('email', $data)) {
                $member->email = $data['email'];
            }

            if (array_key_exists('phone', $data)) {
                $member->phone = $data['phone'];
            }

            if (! empty($data['password'])) {
                $member->password = Hash::make((string) $data['password']);
            }

            if (isset($data['avatar']) && $data['avatar'] instanceof UploadedFile) {
                if ($member->avatar && ! str_starts_with($member->avatar, 'http')) {
                    Storage::disk('public')->delete($member->avatar);
                }
                $member->avatar = $data['avatar']->store('avatars/vendor/'.$ownerId, 'public');
            }

            $member->save();

            return $member->fresh('roles');
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Remove a member from the showroom team.
     */
    public function deleteMember(User $user, int $memberId): void
    {
        $ownerId = $this->roleService->resolveOwnerId($user);
        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);
            $member = $this->findTeamMember($ownerId, $memberId);

            if ($member->id === $ownerId) {
                throw ValidationException::withMessages([
                    'member' => __('vendor/team.errors.cannot_delete_owner'),
                ]);
            }

            if ($member->id === $user->id) {
                throw ValidationException::withMessages([
                    'member' => __('vendor/team.errors.cannot_delete_self'),
                ]);
            }

            if ($member->avatar && ! str_starts_with($member->avatar, 'http')) {
                Storage::disk('public')->delete($member->avatar);
            }

            $member->roles()->detach();
            $member->delete();
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    private function findTeamMember(int $ownerId, int $memberId): User
    {
        $member = User::where('role', UserScope::VENDOR)
            ->where(function (Builder $q) use ($ownerId): void {
                $q->where('id', $ownerId)
                    ->orWhere('manager_id', $ownerId);
            })
            ->with('roles')
            ->find($memberId);

        if (! $member) {
            throw new NotFoundHttpException(__('vendor/team.errors.member_not_found'));
        }

        return $member;
    }

    private function resolveStatus(string|int $status): UserActive
    {
        return match (strtolower((string) $status)) {
            'pending', (string) UserActive::PENDING_PASSWORD->value => UserActive::PENDING_PASSWORD,
            'blocked', 'inactive', (string) UserActive::BLOCKED->value, (string) UserActive::INACTIVE->value => UserActive::BLOCKED,
            default => UserActive::ACTIVE,
        };
    }
}
