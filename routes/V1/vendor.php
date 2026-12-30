<?php

use App\Enums\UserScope;
use App\Http\Controllers\Api\V1\ResetPassword\PasswordResetController;
use App\Http\Controllers\Api\V1\Vendor\AnalyticsController;
use App\Http\Controllers\Api\V1\Vendor\BusinessTypeController;
use App\Http\Controllers\Api\V1\Vendor\CategoryController;
use App\Http\Controllers\Api\V1\Vendor\DashboardController;
use App\Http\Controllers\Api\V1\Vendor\LoginController;
use App\Http\Controllers\Api\V1\Vendor\LogoutController;
use App\Http\Controllers\Api\V1\Vendor\PackageController;
use App\Http\Controllers\Api\V1\Vendor\PromotionController;
use App\Http\Controllers\Api\V1\Vendor\PromotionTypeController;
use App\Http\Controllers\Api\V1\Vendor\ReviewController;
use App\Http\Controllers\Api\V1\Vendor\RoomController;
use App\Http\Controllers\Api\V1\Vendor\SetPasswordController;
use App\Http\Controllers\Api\V1\Vendor\ShowroomController;
use App\Http\Controllers\Api\V1\Vendor\TagController;
use App\Http\Controllers\Api\V1\Vendor\VendorRegistrationController;
use App\Http\Controllers\Api\V1\Vendor\VendorRoleController;
use App\Http\Controllers\Api\V1\Vendor\VendorTeamController;
use Illuminate\Support\Facades\Route;

Route::prefix('vendor')->group(function (): void {
    Route::get('/business-types', BusinessTypeController::class)
        ->name('vendor.business-types.index');

    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('vendor.categories.index');

    Route::get('/tags', [TagController::class, 'index'])
        ->name('vendor.tags.index');

    Route::prefix('auth')->group(function (): void {
        Route::post('/registrations', VendorRegistrationController::class)
            ->name('vendor.registrations.store');

        Route::post('/login', LoginController::class)
            ->name('login');

        Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword'])
            ->defaults('scope', UserScope::VENDOR->value)
            ->name('vendor.auth.forgot-password');

        Route::post('/send-otp', [PasswordResetController::class, 'forgotPassword'])
            ->defaults('scope', UserScope::VENDOR->value)
            ->name('vendor.auth.send-otp');

        Route::post('/verify-otp', [PasswordResetController::class, 'verifyOtp'])
            ->defaults('scope', UserScope::VENDOR->value)
            ->name('vendor.auth.verify-otp');

        Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
            ->defaults('scope', UserScope::VENDOR->value)
            ->name('vendor.auth.reset-password');

        Route::post('/set-password', SetPasswordController::class)
            ->name('set-password');

        Route::post('/logout', LogoutController::class)
            ->middleware('auth:web')
            ->name('logout');
    });

    Route::middleware(['auth:web', 'scope:vendor'])
        ->get('/dashboard', DashboardController::class)
        ->name('vendor.dashboard');

    Route::middleware(['auth:web', 'scope:vendor'])
        ->get('/analytics', AnalyticsController::class)
        ->name('vendor.analytics');

    Route::middleware(['auth:web', 'scope:vendor'])
        ->prefix('showroom')
        ->name('vendor.showroom.')
        ->group(function (): void {
            Route::get('/', [ShowroomController::class, 'show'])->name('show');
            Route::match(['put', 'post'], '/update', [ShowroomController::class, 'update'])->name('update');
            Route::get('/contract', [ShowroomController::class, 'contract'])->name('contract');
            Route::get('/contracts', [ShowroomController::class, 'contracts'])->name('contracts');
            Route::get('/verification', [ShowroomController::class, 'verification'])->name('verification');
            Route::post('/verification', [ShowroomController::class, 'applyVerification'])->name('verification.apply');
            Route::get('/branches', [ShowroomController::class, 'branches'])->name('branches');
        });

    Route::middleware(['auth:web', 'scope:vendor'])
        ->prefix('rooms')
        ->name('vendor.rooms.')
        ->group(function (): void {
            Route::get('/', [RoomController::class, 'index'])->name('index');
            Route::post('store', [RoomController::class, 'store'])->name('store');
            Route::get('show/{room}', [RoomController::class, 'show'])->name('show');
            Route::put('update/{room}', [RoomController::class, 'update'])->name('update');
            Route::delete('delete/{room}', [RoomController::class, 'destroy'])->name('destroy');
            Route::patch('status/{room}', [RoomController::class, 'changeStatus'])->name('change-status');

            // Images
            Route::prefix('{room}/images')->name('images.')->group(function (): void {
                Route::post('/', [RoomController::class, 'uploadImages'])->name('upload');
                Route::delete('/{image}', [RoomController::class, 'deleteImage'])->name('delete');
                Route::patch('/{image}/primary', [RoomController::class, 'setPrimaryImage'])->name('primary');
            });

            // Components & Attributes
            Route::prefix('{room}/components')->name('components.')->group(function (): void {
                Route::post('/', [RoomController::class, 'storeComponent'])->name('store');
                Route::match(['put', 'post'], '/{component}', [RoomController::class, 'updateComponent'])->name('update');
                Route::delete('/{component}', [RoomController::class, 'destroyComponent'])->name('destroy');
            });
        });

    Route::middleware(['auth:web', 'scope:vendor'])
        ->group(function (): void {
            Route::get('/promotion-types', PromotionTypeController::class)
                ->name('vendor.promotion-types.index');

            Route::prefix('promotions')
                ->name('vendor.promotions.')
                ->group(function (): void {
                    Route::get('/', [PromotionController::class, 'index'])->name('index');
                    Route::post('/store', [PromotionController::class, 'store'])->name('store');
                    Route::get('/{promotion}/show', [PromotionController::class, 'show'])->name('show');
                    Route::delete('/{promotion}/delete', [PromotionController::class, 'destroy'])->name('destroy');
                });

            Route::prefix('reviews')
                ->name('vendor.reviews.')
                ->group(function (): void {
                    Route::get('/', [ReviewController::class, 'index'])->name('index');
                    Route::get('/stats', [ReviewController::class, 'stats'])->name('stats');
                    Route::get('/export', [ReviewController::class, 'export'])->name('export');
                    Route::get('/{review}', [ReviewController::class, 'show'])->whereNumber('review')->name('show');
                    Route::post('/{review}/reply', [ReviewController::class, 'storeReply'])->whereNumber('review')->name('reply.store');
                    Route::put('/{review}/reply', [ReviewController::class, 'updateReply'])->whereNumber('review')->name('reply.update');
                    Route::delete('/{review}/reply', [ReviewController::class, 'deleteReply'])->whereNumber('review')->name('reply.delete');
                });

            Route::prefix('packages')
                ->name('vendor.packages.')
                ->group(function (): void {
                    Route::get('/', [PackageController::class, 'index'])->name('index');
                    Route::post('/', [PackageController::class, 'store'])->name('store');
                    Route::get('/{package}', [PackageController::class, 'show'])->whereNumber('package')->name('show');
                    Route::match(['put', 'post'], '/{package}', [PackageController::class, 'update'])->whereNumber('package')->name('update');
                    Route::delete('/{package}', [PackageController::class, 'destroy'])->whereNumber('package')->name('destroy');
                    Route::patch('/{package}/status', [PackageController::class, 'changeStatus'])->whereNumber('package')->name('change-status');
                });

            Route::prefix('team')
                ->name('vendor.team.')
                ->group(function (): void {
                    Route::get('/', [VendorTeamController::class, 'index'])->name('index');
                    Route::post('/', [VendorTeamController::class, 'store'])->name('store');
                    Route::match(['put', 'post'], '/{member}', [VendorTeamController::class, 'update'])->whereNumber('member')->name('update');
                    Route::delete('/{member}', [VendorTeamController::class, 'destroy'])->whereNumber('member')->name('destroy');
                });

            Route::prefix('roles')
                ->name('vendor.roles.')
                ->group(function (): void {
                    Route::get('/', [VendorRoleController::class, 'index'])->name('index');
                    Route::get('/permissions', [VendorRoleController::class, 'permissions'])->name('permissions');
                    Route::post('/', [VendorRoleController::class, 'store'])->name('store');
                    Route::put('/{role}', [VendorRoleController::class, 'update'])->name('update');
                    Route::delete('/{role}', [VendorRoleController::class, 'destroy'])->name('destroy');
                });
        });
});
