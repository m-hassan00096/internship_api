<?php

use App\Enums\UserScope;
use App\Http\Controllers\Api\V1\Mobile\AuthRegisterMobileController;
use App\Http\Controllers\Api\V1\Mobile\FilterController;
use App\Http\Controllers\Api\V1\Mobile\GoogleLoginMobileController;
use App\Http\Controllers\Api\V1\Mobile\LoginMobileController;
use App\Http\Controllers\Api\V1\Mobile\LogoutMobileController;
use App\Http\Controllers\Api\V1\ResetPassword\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->group(function (): void {
    Route::get('/filters', FilterController::class)->name('mobile.filters');

    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [AuthRegisterMobileController::class, 'register'])->name('mobile.auth.register');
        Route::post('/verify-phone', [AuthRegisterMobileController::class, 'verifyPhone'])->name('mobile.auth.verify-phone');
        Route::post('/resend-otp', [AuthRegisterMobileController::class, 'resendOtp'])->name('mobile.auth.resend-otp');
        Route::post('/login', LoginMobileController::class);
        Route::post('/google', GoogleLoginMobileController::class)->name('mobile.auth.google');

        Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword'])
            ->defaults('scope', UserScope::CLIENT->value)
            ->name('mobile.auth.forgot-password');

        Route::post('/send-otp', [PasswordResetController::class, 'forgotPassword'])
            ->defaults('scope', UserScope::CLIENT->value)
            ->name('mobile.auth.send-otp');

        Route::post('/verify-otp', [PasswordResetController::class, 'verifyOtp'])
            ->defaults('scope', UserScope::CLIENT->value)
            ->name('mobile.auth.verify-otp');

        Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
            ->defaults('scope', UserScope::CLIENT->value)
            ->name('mobile.auth.reset-password');

        Route::post('/logout', LogoutMobileController::class)
            ->middleware('auth:sanctum');
    });
});
