
<?php

use App\Enums\UserScope;
use App\Http\Controllers\Api\V1\Client\AuthRegisterController;
use App\Http\Controllers\Api\V1\Client\CategoryController;
use App\Http\Controllers\Api\V1\Client\ComparisonController;
use App\Http\Controllers\Api\V1\Client\ContactInfoController;
use App\Http\Controllers\Api\V1\Client\FaqController;
use App\Http\Controllers\Api\V1\Client\FavoriteController;
use App\Http\Controllers\Api\V1\Client\GoogleAuthClientController;
use App\Http\Controllers\Api\V1\Client\HomeController;
use App\Http\Controllers\Api\V1\Client\LoginController;
use App\Http\Controllers\Api\V1\Client\LogoutController;
use App\Http\Controllers\Api\V1\Client\MyHomeController;
use App\Http\Controllers\Api\V1\Client\PackageController;
use App\Http\Controllers\Api\V1\Client\PageController;
use App\Http\Controllers\Api\V1\Client\ProfileController;
use App\Http\Controllers\Api\V1\Client\ReviewController;
use App\Http\Controllers\Api\V1\Client\RoomController;
use App\Http\Controllers\Api\V1\Client\SearchController;
use App\Http\Controllers\Api\V1\Client\ShowroomController;
use App\Http\Controllers\Api\V1\ResetPassword\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::prefix('client')->group(function (): void {
    Route::get('/home', HomeController::class)->name('client.home');
    Route::get('/categories', CategoryController::class)->name('client.categories.index');
    Route::get('/search', SearchController::class)->name('client.search');

    Route::prefix('rooms')->name('client.rooms.')->group(function (): void {
        Route::get('/', [RoomController::class, 'index'])->name('index');
        Route::get('/compare', [RoomController::class, 'compare'])
            ->middleware(['auth:web,sanctum', 'scope:client'])
            ->name('compare');
        Route::get('/{room}', [RoomController::class, 'show'])
            ->whereNumber('room')
            ->name('show');
        Route::post('/{room}/reviews', [RoomController::class, 'storeReview'])
            ->whereNumber('room')
            ->middleware(['auth:web,sanctum', 'scope:client'])
            ->name('reviews.store');
    });

    Route::get('/contact-info', ContactInfoController::class)->name('client.contact-info');
    Route::get('/faqs', FaqController::class)->name('client.faqs.index');
    Route::get('/pages/{slug}', PageController::class)->name('client.pages.show');

    Route::prefix('packages')
        ->name('client.packages.')
        ->group(function (): void {
            Route::get('/', [PackageController::class, 'index'])->name('index');
            Route::get('/{package}', [PackageController::class, 'show'])->whereNumber('package')->name('show');
        });

    Route::prefix('showrooms')
        ->name('client.showrooms.')
        ->group(function (): void {
            Route::get('/', [ShowroomController::class, 'index'])->name('index');
            Route::get('/{showroom}', [ShowroomController::class, 'show'])->name('show');
            Route::post('/{showroom}/reviews', [ShowroomController::class, 'storeReview'])
                ->middleware(['auth:web,sanctum', 'scope:client'])
                ->name('reviews.store');
        });

    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [AuthRegisterController::class, 'register'])->name('client.auth.register');
        Route::post('/verify-phone', [AuthRegisterController::class, 'verifyPhone'])->name('client.auth.verify-phone');
        Route::post('/resend-otp', [AuthRegisterController::class, 'resendOtp'])->name('client.auth.resend-otp');
        Route::post('/login', LoginController::class)->name('login');
        Route::post('/google', [GoogleAuthClientController::class, 'loginWithToken'])->name('client.auth.google');
        Route::get('/google/redirect', [GoogleAuthClientController::class, 'redirect'])->name('client.auth.google.redirect');
        Route::get('/google/callback', [GoogleAuthClientController::class, 'callback'])->name('client.auth.google.callback');

        Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword'])
            ->defaults('scope', UserScope::CLIENT->value)
            ->name('client.auth.forgot-password');

        Route::post('/send-otp', [PasswordResetController::class, 'forgotPassword'])
            ->defaults('scope', UserScope::CLIENT->value)
            ->name('client.auth.send-otp');

        Route::post('/verify-otp', [PasswordResetController::class, 'verifyOtp'])
            ->defaults('scope', UserScope::CLIENT->value)
            ->name('client.auth.verify-otp');

        Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
            ->defaults('scope', UserScope::CLIENT->value)
            ->name('client.auth.reset-password');

        Route::post('/logout', LogoutController::class)
            ->middleware('auth:web')
            ->name('logout');
    });

    Route::middleware(['auth:web,sanctum', 'scope:client'])
        ->prefix('reviews')
        ->name('client.reviews.')
        ->group(function (): void {
            Route::put('/{review}', [ReviewController::class, 'update'])->whereNumber('review')->name('update');
            Route::delete('/{review}', [ReviewController::class, 'destroy'])->whereNumber('review')->name('destroy');
        });

    Route::middleware(['auth:web,sanctum', 'scope:client'])
        ->prefix('profile')
        ->name('client.profile.')
        ->group(function (): void {
            Route::get('/', [ProfileController::class, 'show'])->name('show');
            Route::match(['post', 'put'], '/update', [ProfileController::class, 'update'])->name('update');
            Route::delete('/destroy/avatar', [ProfileController::class, 'destroyAvatar'])->name('avatar.destroy');
            Route::put('/update-password', [ProfileController::class, 'updatePassword'])->name('password.update');
            Route::delete('/destroy', [ProfileController::class, 'destroy'])->name('destroy');
        });

    Route::middleware(['auth:web,sanctum', 'scope:client'])
        ->prefix('favorites')
        ->name('client.favorites.')
        ->group(function (): void {
            Route::get('/', [FavoriteController::class, 'index'])->name('index');
            Route::post('/{room}', [FavoriteController::class, 'store'])->whereNumber('room')->name('store');
            Route::delete('/{room}', [FavoriteController::class, 'destroy'])->whereNumber('room')->name('destroy');
        });

    Route::middleware(['auth:web,sanctum', 'scope:client'])
        ->prefix('comparisons')
        ->name('client.comparisons.')
        ->group(function (): void {
            Route::put('/', [ComparisonController::class, 'sync'])->name('sync');
            Route::delete('/', [ComparisonController::class, 'clear'])->name('clear');
            Route::post('/{room}', [ComparisonController::class, 'store'])->whereNumber('room')->name('store');
            Route::delete('/{room}', [ComparisonController::class, 'destroy'])->whereNumber('room')->name('destroy');
        });

    Route::middleware(['auth:web,sanctum', 'scope:client'])
        ->prefix('my-home')
        ->name('client.my-home.')
        ->group(function (): void {
            Route::get('/', [MyHomeController::class, 'show'])->name('show');
            Route::match(['put', 'patch'], '/', [MyHomeController::class, 'update'])->name('update');
            Route::post('/spaces', [MyHomeController::class, 'storeSpace'])->name('spaces.store');
            Route::match(['put', 'patch'], '/spaces/{space}', [MyHomeController::class, 'updateSpace'])
                ->whereNumber('space')
                ->name('spaces.update');
            Route::delete('/spaces/{space}/room', [MyHomeController::class, 'clearSpaceRoom'])
                ->whereNumber('space')
                ->name('spaces.room.destroy');
            Route::delete('/spaces/{space}', [MyHomeController::class, 'destroySpace'])
                ->whereNumber('space')
                ->name('spaces.destroy');
        });
});
