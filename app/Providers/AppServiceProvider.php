<?php

namespace App\Providers;

use App\Enums\UserScope;
use App\Models\Package;
use App\Models\Permission;
use App\Models\User;
use App\Models\Room;
use App\Models\Showroom;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, $ability) {
            return $user instanceof User
                && $user->role === UserScope::ADMIN
                && $user->hasRole('Super Admin')
                && Permission::existsByName($ability, UserScope::ADMIN)
                ? true : null;
        });

        Relation::morphMap([
            'room' => Room::class,
            'showroom' => Showroom::class,
            'package' => Package::class,
        ]);
    }
}
