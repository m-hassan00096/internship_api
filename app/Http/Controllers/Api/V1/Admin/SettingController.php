<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ManageSettingsActionRequest;
use App\Http\Requests\V1\Admin\UpdateNotificationRuleRequest;
use App\Http\Requests\V1\Admin\UpdateNotificationTemplateRequest;
use App\Http\Requests\V1\Admin\UpdateSettingsRequest;
use App\Http\Requests\V1\Admin\ViewSettingsRequest;
use App\Http\Resources\V1\Admin\AdminNotificationDeliveryResource;
use App\Http\Resources\V1\Admin\AdminNotificationRuleResource;
use App\Http\Resources\V1\Admin\AdminNotificationTemplateResource;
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

    /**
     * List event notification routing rules.
     */
    public function notificationRules(ViewSettingsRequest $request): JsonResponse
    {
        $rules = $this->settingService->getNotificationRules();

        return ApiResponse::success(
            AdminNotificationRuleResource::collection($rules),
            __('admin/settings.messages.rules_retrieved')
        );
    }

    /**
     * Update a specific event notification routing rule.
     */
    public function updateNotificationRule(UpdateNotificationRuleRequest $request, int|string $id): JsonResponse
    {
        $rule = $this->settingService->updateNotificationRule(
            $id,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new AdminNotificationRuleResource($rule),
            __('admin/settings.messages.rule_updated')
        );
    }

    /**
     * List notification templates.
     */
    public function notificationTemplates(ViewSettingsRequest $request): JsonResponse
    {
        $templates = $this->settingService->getNotificationTemplates();

        return ApiResponse::success(
            AdminNotificationTemplateResource::collection($templates),
            __('admin/settings.messages.templates_retrieved')
        );
    }

    /**
     * Update a specific notification template.
     */
    public function updateNotificationTemplate(UpdateNotificationTemplateRequest $request, int|string $id): JsonResponse
    {
        $template = $this->settingService->updateNotificationTemplate(
            $id,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new AdminNotificationTemplateResource($template),
            __('admin/settings.messages.template_updated')
        );
    }

    /**
     * List recent notification delivery attempts.
     */
    public function notificationDeliveries(ViewSettingsRequest $request): JsonResponse
    {
        $paginator = $this->settingService->getNotificationDeliveries(
            channel: $request->query('channel'),
            status: $request->query('status'),
            perPage: (int) $request->query('perPage', 10)
        );

        return ApiResponse::success([
            'items' => AdminNotificationDeliveryResource::collection($paginator->items()),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], __('admin/settings.messages.deliveries_retrieved'));
    }

    /**
     * Test mail gateway connectivity and verify configuration.
     */
    public function testMailGateway(ManageSettingsActionRequest $request): JsonResponse
    {
        $result = $this->settingService->testMailGateway($request->user());

        if (! $result['connected']) {
            return ApiResponse::error(
                __('admin/settings.messages.gateway_failed'),
                HttpStatusCode::UNPROCESSABLE_ENTITY,
                $result
            );
        }

        return ApiResponse::success(
            $result,
            __('admin/settings.messages.gateway_tested')
        );
    }
}
