<?php

use App\Enums\UserScope;
use App\Http\Controllers\Api\V1\Admin\AdminRolePermissionController;
use App\Http\Controllers\Api\V1\Admin\AnalyticsController;
use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Http\Controllers\Api\V1\Admin\CommercialAccountController;
use App\Http\Controllers\Api\V1\Admin\ContactInfoController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\FaqController;
use App\Http\Controllers\Api\V1\Admin\LoginController;
use App\Http\Controllers\Api\V1\Admin\LogoutController;
use App\Http\Controllers\Api\V1\Admin\PageController;
use App\Http\Controllers\Api\V1\Admin\PromotionController;
use App\Http\Controllers\Api\V1\Admin\ReviewController;
use App\Http\Controllers\Api\V1\Admin\SettingController;
use App\Http\Controllers\Api\V1\Admin\ShowroomContractController;
use App\Http\Controllers\Api\V1\Admin\ShowroomController;
use App\Http\Controllers\Api\V1\Admin\ShowroomPackageController;
use App\Http\Controllers\Api\V1\Admin\ShowroomRoomController;
use App\Http\Controllers\Api\V1\Admin\ShowroomVerificationController;
use App\Http\Controllers\Api\V1\Admin\StaffController;
use App\Http\Controllers\Api\V1\Admin\TagController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Admin\VendorRegistrationController;
use App\Http\Controllers\Api\V1\ResetPassword\PasswordResetController;
use App\Http\Middleware\RecordAdminAuditLog;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('/login', LoginController::class)
            ->name('login');

        Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword'])
            ->defaults('scope', UserScope::ADMIN->value)
            ->name('admin.auth.forgot-password');

        Route::post('/send-otp', [PasswordResetController::class, 'forgotPassword'])
            ->defaults('scope', UserScope::ADMIN->value)
            ->name('admin.auth.send-otp');

        Route::post('/verify-otp', [PasswordResetController::class, 'verifyOtp'])
            ->defaults('scope', UserScope::ADMIN->value)
            ->name('admin.auth.verify-otp');

        Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
            ->defaults('scope', UserScope::ADMIN->value)
            ->name('admin.auth.reset-password');

        Route::post('/logout', LogoutController::class)
            ->middleware('auth:web')
            ->name('logout');
    });

    Route::middleware([RecordAdminAuditLog::class])->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.dashboard');

    Route::prefix('analytics')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.analytics.')
        ->group(function (): void {
            Route::get('/', [AnalyticsController::class, 'index'])->name('index');
            Route::get('/export', [AnalyticsController::class, 'export'])->name('export');
        });

    Route::prefix('commercial-accounts')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.commercial-accounts.')
        ->group(function (): void {
            Route::get('/', [CommercialAccountController::class, 'index'])
                ->middleware('role_or_permission:Super Admin|view showrooms|manage showroom contracts')
                ->name('index');
            Route::patch('/{id}/limits', [CommercialAccountController::class, 'updateLimits'])->whereNumber('id')->name('limits.update');
        });

    Route::prefix('vendor-registrations')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.vendor-registrations.')
        ->group(function (): void {
            Route::get('/', [VendorRegistrationController::class, 'index'])
                ->name('index');

            Route::get('/{id}', [VendorRegistrationController::class, 'show'])
                ->name('show');

            Route::patch('/{id}/status', [VendorRegistrationController::class, 'changeStatus'])
                ->name('change-status');

            Route::post('/{id}/approve', [VendorRegistrationController::class, 'approve'])
                ->name('approve');

            Route::post('/{id}/reject', [VendorRegistrationController::class, 'reject'])
                ->name('reject');

            Route::post('/{id}/setup', [VendorRegistrationController::class, 'setup'])
                ->name('setup');
        });

    Route::prefix('showrooms')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.showrooms.')
        ->group(function (): void {
            Route::get('/', [ShowroomController::class, 'index'])->name('index');
            Route::post('/', [ShowroomController::class, 'store'])->name('store');
            Route::get('/{id}', [ShowroomController::class, 'show'])->whereNumber('id')->name('show');
            Route::patch('/{id}/status', [ShowroomController::class, 'updateStatus'])->whereNumber('id')->name('update-status');

            // Rooms Module
            Route::prefix('rooms')->group(function (): void {
                Route::get('/{id}', [ShowroomRoomController::class, 'index'])
                    ->whereNumber('id')
                    ->name('rooms');
            });

            // Packages Module
            Route::prefix('packages')->group(function (): void {
                Route::get('/{id}', [ShowroomPackageController::class, 'index'])
                    ->whereNumber('id')
                    ->name('packages');
            });

            // Contracts Module
            Route::prefix('contracts')->group(function (): void {
                Route::get('/{id}', [ShowroomContractController::class, 'show'])
                    ->name('contracts');
                Route::get('/{id}/history', [ShowroomContractController::class, 'history'])
                    ->name('contracts.history');
                Route::post('/{id}/renew', [ShowroomContractController::class, 'renew'])
                    ->name('contracts.renew');
            });

            // Verification Module
            Route::prefix('verifications')->group(function (): void {
                Route::get('/{id}', [ShowroomVerificationController::class, 'history'])
                    ->name('verifications');
                Route::post('/{id}', [ShowroomVerificationController::class, 'manage'])
                    ->name('verification');
            });
        });

    Route::prefix('staff')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.staff.')
        ->group(function (): void {
            Route::get('/', [StaffController::class, 'index'])->name('index');
            Route::get('/roles', [StaffController::class, 'roles'])->name('roles');
            Route::post('/', [StaffController::class, 'store'])->name('store');
            Route::get('/{id}', [StaffController::class, 'show'])->whereNumber('id')->name('show');
            Route::put('/{id}', [StaffController::class, 'update'])->whereNumber('id')->name('update');
            Route::delete('/{id}', [StaffController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });

    Route::prefix('roles')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.roles.')
        ->group(function (): void {
            Route::get('/{role}/permissions', [AdminRolePermissionController::class, 'show'])->name('permissions.show');
            Route::put('/{role}/permissions', [AdminRolePermissionController::class, 'update'])->name('permissions.update');
        });

    Route::prefix('users')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.users.')
        ->group(function (): void {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/{id}', [UserController::class, 'show'])->whereNumber('id')->name('show');
            Route::patch('/{id}/status', [UserController::class, 'updateStatus'])->whereNumber('id')->name('update-status');
            Route::delete('/{id}', [UserController::class, 'destroy'])
                ->middleware('role_or_permission:Super Admin|manage app users|delete users')
                ->whereNumber('id')->name('destroy');
        });

    Route::prefix('categories')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.categories.')
        ->group(function (): void {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('store', [CategoryController::class, 'store'])->name('store');
            Route::get('/{id}', [CategoryController::class, 'show'])->whereNumber('id')->name('show');
            Route::match(['put', 'post'], 'update/{id}', [CategoryController::class, 'update'])->whereNumber('id')->name('update');
            Route::patch('/status/{id}', [CategoryController::class, 'toggleStatus'])->whereNumber('id')->name('toggle-status');
        });

    Route::prefix('tags')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.tags.')
        ->group(function (): void {
            Route::get('/', [TagController::class, 'index'])->name('index');
            Route::post('store', [TagController::class, 'store'])->name('store');
            Route::get('/{id}', [TagController::class, 'show'])->whereNumber('id')->name('show');
            Route::put('update/{id}', [TagController::class, 'update'])->whereNumber('id')->name('update');
            Route::patch('/status/{id}', [TagController::class, 'toggleStatus'])->whereNumber('id')->name('toggle-status');
        });

    Route::prefix('reviews')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.reviews.')
        ->group(function (): void {
            Route::get('/', [ReviewController::class, 'index'])->name('index');
            Route::get('/export', [ReviewController::class, 'export'])->name('export');
            Route::get('/{id}', [ReviewController::class, 'show'])->whereNumber('id')->name('show');
            Route::patch('/{id}/status', [ReviewController::class, 'updateStatus'])->whereNumber('id')->name('update-status');
        });

    Route::prefix('promotions')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.promotions.')
        ->group(function (): void {
            Route::get('/active', [PromotionController::class, 'activeList'])->name('active');
            Route::get('/requests', [PromotionController::class, 'requestsList'])->name('requests');
            Route::get('/pricing', [PromotionController::class, 'pricingSettings'])->name('pricing');
            Route::put('/pricing/update', [PromotionController::class, 'updatePricing'])->name('pricing.update');
            Route::get('/{id}', [PromotionController::class, 'show'])->whereNumber('id')->name('show');
            Route::patch('/{id}/status', [PromotionController::class, 'updateStatus'])->whereNumber('id')->name('update-status');
        });

    Route::prefix('cms/faqs')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.cms.faqs.')
        ->group(function (): void {
            Route::get('/', [FaqController::class, 'index'])->name('index');
            Route::get('/categories', [FaqController::class, 'categories'])->name('categories');
            Route::post('/store', [FaqController::class, 'store'])->name('store');
            Route::get('/{id}', [FaqController::class, 'show'])->whereNumber('id')->name('show');
            Route::put('/update/{id}', [FaqController::class, 'update'])->whereNumber('id')->name('update');
            Route::patch('/status/{id}', [FaqController::class, 'updateStatus'])->whereNumber('id')->name('update-status');
        });

    Route::prefix('cms/contact-info')
        ->middleware(['auth:web', 'scope:admin'])
        ->name('admin.cms.contact-info.')
        ->group(function (): void {
            Route::get('/', [ContactInfoController::class, 'show'])->name('show');
            Route::put('/update', [ContactInfoController::class, 'update'])->name('update');
        });

        Route::prefix('cms/pages')
            ->middleware(['auth:web', 'scope:admin'])
            ->name('admin.cms.pages.')
            ->group(function (): void {
                Route::get('/', [PageController::class, 'index'])->name('index');
                Route::get('/{slug}', [PageController::class, 'show'])->name('show');
                Route::put('/update/{slug}', [PageController::class, 'update'])->name('update');
                Route::patch('/status/{slug}', [PageController::class, 'updateStatus'])->name('update-status');
            });

        Route::prefix('settings')
            ->middleware(['auth:web', 'scope:admin'])
            ->name('admin.settings.')
            ->group(function (): void {
                Route::get('/', [SettingController::class, 'show'])->name('show');
                Route::put('/update', [SettingController::class, 'update'])->name('update');

                Route::prefix('notifications')->name('notifications.')->group(function (): void {
                    Route::get('/rules', [SettingController::class, 'notificationRules'])->name('rules.index');
                    Route::put('/rules/{id}', [SettingController::class, 'updateNotificationRule'])->whereNumber('id')->name('rules.update');
                    Route::get('/templates', [SettingController::class, 'notificationTemplates'])->name('templates.index');
                    Route::put('/templates/{id}', [SettingController::class, 'updateNotificationTemplate'])->whereNumber('id')->name('templates.update');
                    Route::get('/deliveries', [SettingController::class, 'notificationDeliveries'])->name('deliveries.index');
                    Route::post('/test-gateway', [SettingController::class, 'testMailGateway'])->name('test-gateway');
                });
            });

        Route::prefix('audit-logs')
            ->middleware(['auth:web', 'scope:admin'])
            ->name('admin.audit-logs.')
            ->group(function (): void {
                Route::get('/', [AuditLogController::class, 'index'])->name('index');
                Route::get('/export', [AuditLogController::class, 'export'])->name('export');
                Route::get('/{id}', [AuditLogController::class, 'show'])->whereNumber('id')->name('show');
            });
    });
});
