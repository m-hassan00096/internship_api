<?php

namespace App\Providers;

use App\Models\Package;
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
            return method_exists($user, 'hasRole') && $user->hasRole('Super Admin') ? true : null;
        });

        Relation::morphMap([
            'room' => Room::class,
            'showroom' => Showroom::class,
            'package' => Package::class,
        ]);
    }
}
