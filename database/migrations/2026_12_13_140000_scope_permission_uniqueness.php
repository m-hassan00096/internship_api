<?php

use App\Enums\UserScope;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->unique(['name', 'guard_name', 'scope'], 'permissions_name_guard_scope_unique');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropUnique(['name', 'guard_name']);
        });

        DB::transaction(function () {
            // The old PermissionScope enum used 0 for Admin. Vendor remains 1.
            DB::table('permissions')->where('scope', 0)->update(['scope' => UserScope::ADMIN->value]);

            // These names were already shared by the old seeder across scopes.
            $shared = [
                'manage products' => [UserScope::ADMIN, UserScope::VENDOR],
                'view orders' => [UserScope::ADMIN, UserScope::VENDOR],
                'view profile' => [UserScope::ADMIN, UserScope::VENDOR, UserScope::CLIENT],
                'update profile' => [UserScope::VENDOR, UserScope::CLIENT],
            ];

            foreach ($shared as $name => $scopes) {
                $existing = DB::table('permissions')->where('name', $name)->where('guard_name', 'web')->get();

                if ($existing->isEmpty()) {
                    continue;
                }

                foreach ($scopes as $scope) {
                    $targetId = $existing->firstWhere('scope', $scope->value)?->id
                        ?? DB::table('permissions')->insertGetId([
                            'name' => $name,
                            'guard_name' => 'web',
                            'scope' => $scope->value,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                    foreach ($existing as $source) {
                        if ($source->id === $targetId) {
                            continue;
                        }

                        $this->moveRolePermissions($source->id, $targetId, $scope);
                        $this->moveDirectPermissions($source->id, $targetId, $scope);
                    }
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function moveRolePermissions(int $sourceId, int $targetId, UserScope $scope): void
    {
        if ($scope === UserScope::CLIENT) {
            return;
        }

        $roles = DB::table('role_has_permissions')
            ->join('roles', 'roles.id', '=', 'role_has_permissions.role_id')
            ->where('role_has_permissions.permission_id', $sourceId)
            ->when($scope === UserScope::ADMIN,
                fn ($query) => $query->whereNull('roles.team_id'),
                fn ($query) => $query->whereNotNull('roles.team_id'))
            ->pluck('roles.id');

        foreach ($roles as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $targetId,
                'role_id' => $roleId,
            ]);

            DB::table('role_has_permissions')->where('permission_id', $sourceId)->where('role_id', $roleId)->delete();
        }
    }

    private function moveDirectPermissions(int $sourceId, int $targetId, UserScope $scope): void
    {
        $assignments = DB::table('model_has_permissions')
            ->join('users', 'users.id', '=', 'model_has_permissions.model_id')
            ->where('model_has_permissions.permission_id', $sourceId)
            ->where('model_has_permissions.model_type', (new User)->getMorphClass())
            ->where('users.role', $scope->value)
            ->select('model_has_permissions.*')
            ->get();

        foreach ($assignments as $assignment) {
            $original = (array) $assignment;
            DB::table('model_has_permissions')->insertOrIgnore(array_replace($original, ['permission_id' => $targetId]));
            DB::table('model_has_permissions')->where($original)->delete();
        }
    }

    public function down(): void
    {
        // The old schema cannot represent clients or repeated names without losing scope information.
        if (DB::table('permissions')->where('scope', UserScope::CLIENT->value)->exists()
            || DB::table('permissions')->select('name', 'guard_name')->groupBy('name', 'guard_name')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Cannot roll back scoped permissions without losing scope information.');
        }

        DB::table('permissions')->where('scope', UserScope::ADMIN->value)->update(['scope' => 0]);

        Schema::table('permissions', function (Blueprint $table) {
            $table->unique(['name', 'guard_name']);
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropUnique('permissions_name_guard_scope_unique');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
