<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\UpdateSettingsRequest;
use App\Http\Requests\V1\Admin\ViewSettingsRequest;
use App\Http\Resources\V1\Admin\AdminSettingResource;
use App\Services\V1\Admin\AdminSettingService;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function __construct(
        private AdminSettingService $settingService
    ) {}

    /**
     * Display general platform settings.
     */
    public function show(ViewSettingsRequest $request): JsonResponse
    {
        return ApiResponse::success(
            new AdminSettingResource($this->settingService->getSettings()),
            __('admin/settings.messages.retrieved')
        );
    }

    /**
     * Update general platform settings.
     */
    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $setting = $this->settingService->updateSettings(
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new AdminSettingResource($setting),
            __('admin/settings.messages.updated')
        );
    }
}
