<?php

namespace App\Models;

use App\Enums\UserScope;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Exceptions\PermissionAlreadyExists;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Guard;
use Spatie\Permission\Models\Permission as SpatiePermission;

use function Illuminate\Support\enum_value;

class Permission extends SpatiePermission
{
    protected $fillable = [
        'name',
        'guard_name',
        'scope',
    ];

    protected function casts(): array
    {
        return [
            'scope' => UserScope::class,
        ];
    }

    public function scopeForScope(Builder $query, UserScope $scope): Builder
    {
        return $query->where('scope', $scope->value);
    }

    public function scopeForAdmin(Builder $query): Builder
    {
        return $query->forScope(UserScope::ADMIN);
    }

    public function scopeForVendor(Builder $query): Builder
    {
        return $query->forScope(UserScope::VENDOR);
    }

    public function scopeForClient(Builder $query): Builder
    {
        return $query->forScope(UserScope::CLIENT);
    }

    public static function create(array $attributes = [])
    {
        $attributes['guard_name'] ??= Guard::getDefaultName(static::class);
        $attributes['scope'] ??= UserScope::VENDOR->value;

        if (static::query()->where([
            'name' => $attributes['name'],
            'guard_name' => $attributes['guard_name'],
            'scope' => $attributes['scope'] instanceof UserScope ? $attributes['scope']->value : $attributes['scope'],
        ])->exists()) {
            throw PermissionAlreadyExists::create($attributes['name'], $attributes['guard_name']);
        }

        return static::query()->create($attributes);
    }

    public static function findOrCreate(BackedEnum|string $name, ?string $guardName = null, UserScope $scope = UserScope::VENDOR): PermissionContract
    {
        $name = enum_value($name);

        return static::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => $guardName ?? Guard::getDefaultName(static::class),
            'scope' => $scope->value,
        ]);
    }

    public static function findByName(BackedEnum|string $name, ?string $guardName = null, ?UserScope $scope = null): PermissionContract
    {
        $name = enum_value($name);
        $guardName ??= Guard::getDefaultName(static::class);
        $parameters = ['name' => $name, 'guard_name' => $guardName];

        if ($scope !== null) {
            $parameters['scope'] = $scope;
        }

        $permissions = static::getPermissions($parameters);

        // An ambiguous name must be resolved with an explicit scope.
        if ($permissions->count() !== 1) {
            throw PermissionDoesNotExist::create($name, $guardName);
        }

        return $permissions->first();
    }

    public static function existsByName(string $name, UserScope $scope, string $guardName = 'web'): bool
    {
        return static::getPermissions([
            'name' => $name,
            'guard_name' => $guardName,
            'scope' => $scope,
        ])->isNotEmpty();
    }

    /**
     * @param  array<int, string>  $names
     * @return Collection<int, self>
     */
    public static function forNames(array $names, UserScope $scope, string $guardName = 'web'): Collection
    {
        $permissions = static::query()->forScope($scope)
            ->where('guard_name', $guardName)
            ->whereIn('name', $names)
            ->get();

        foreach ($names as $name) {
            if (! $permissions->contains('name', $name)) {
                throw PermissionDoesNotExist::create($name, $guardName);
            }
        }

        return $permissions;
    }
}
