<?php

namespace App\Services\V1\Admin;

use App\Models\Setting;
use App\Models\User;

class AdminSettingService
{
    public function __construct(
        private AdminAuditLogService $auditLogService
    ) {}

    /**
     * Retrieve the singleton general platform settings.
     */
    public function getSettings(): Setting
    {
        return Setting::instance()->load('updatedBy');
    }

    /**
     * Update general platform settings and record an audit trail diff.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data, User $admin): Setting
    {
        $setting = Setting::instance();

        $oldSnapshot = $setting->only([
            'platform_name',
            'platform_tagline',
            'support_email',
            'support_phone',
            'default_locale',
            'default_currency',
            'default_contract_months',
            'contract_renewal_alert_days',
            'default_room_promotion_daily_price',
            'maintenance_mode',
            'maintenance_message',
            'allow_client_registration',
            'allow_vendor_registration',
            'require_admin_review_before_activation',
            'auto_approve_reviews',
            'max_comparison_rooms',
            'max_room_images',
            'otp_expiry_seconds',
            'otp_resend_cooldown_seconds',
            'enable_whatsapp_notifications',
            'enable_email_notifications',
        ]);

        $payload = [];

        if (isset($data['platformName']) && is_array($data['platformName'])) {
            $current = $setting->platform_name ?? [];
            $payload['platform_name'] = [
                'ar' => $data['platformName']['ar'] ?? ($current['ar'] ?? 'BaytFolio — بيت فوليو'),
                'en' => $data['platformName']['en'] ?? ($current['en'] ?? 'BaytFolio Platform'),
            ];
        }

        if (array_key_exists('platformTagline', $data)) {
            $current = $setting->platform_tagline ?? [];
            $tagline = is_array($data['platformTagline']) ? $data['platformTagline'] : [];
            $payload['platform_tagline'] = [
                'ar' => array_key_exists('ar', $tagline) ? (string) ($tagline['ar'] ?? '') : ($current['ar'] ?? ''),
                'en' => array_key_exists('en', $tagline) ? (string) ($tagline['en'] ?? '') : ($current['en'] ?? ''),
            ];
        }

        if (array_key_exists('maintenanceMessage', $data)) {
            $current = $setting->maintenance_message ?? [];
            $msg = is_array($data['maintenanceMessage']) ? $data['maintenanceMessage'] : [];
            $payload['maintenance_message'] = [
                'ar' => array_key_exists('ar', $msg) ? (string) ($msg['ar'] ?? '') : ($current['ar'] ?? ''),
                'en' => array_key_exists('en', $msg) ? (string) ($msg['en'] ?? '') : ($current['en'] ?? ''),
            ];
        }

        $directMap = [
            'supportEmail' => 'support_email',
            'supportPhone' => 'support_phone',
            'defaultLocale' => 'default_locale',
            'defaultCurrency' => 'default_currency',
            'defaultContractMonths' => 'default_contract_months',
            'contractRenewalAlertDays' => 'contract_renewal_alert_days',
            'defaultRoomPromotionDailyPrice' => 'default_room_promotion_daily_price',
            'maintenanceMode' => 'maintenance_mode',
            'allowClientRegistration' => 'allow_client_registration',
            'allowVendorRegistration' => 'allow_vendor_registration',
            'requireAdminReviewBeforeActivation' => 'require_admin_review_before_activation',
            'autoApproveReviews' => 'auto_approve_reviews',
            'maxComparisonRooms' => 'max_comparison_rooms',
            'maxRoomImages' => 'max_room_images',
            'otpExpirySeconds' => 'otp_expiry_seconds',
            'otpResendCooldownSeconds' => 'otp_resend_cooldown_seconds',
            'enableWhatsappNotifications' => 'enable_whatsapp_notifications',
            'enableEmailNotifications' => 'enable_email_notifications',
        ];

        foreach ($directMap as $inputKey => $column) {
            if (array_key_exists($inputKey, $data)) {
                $payload[$column] = $data[$inputKey];
            }
        }

        if ($payload !== []) {
            $payload['updated_by'] = $admin->id;
            $setting->update($payload);

            $changedNew = [];
            $changedOld = [];
            foreach ($payload as $col => $val) {
                if ($col === 'updated_by') {
                    continue;
                }
                if (($oldSnapshot[$col] ?? null) != $val) {
                    $changedOld[$col] = $oldSnapshot[$col] ?? null;
                    $changedNew[$col] = $val;
                }
            }

            if ($changedNew !== []) {
                $this->auditLogService->record(
                    actor: $admin,
                    module: 'settings',
                    action: 'admin.settings.update',
                    description: 'تحديث الإعدادات العامة للمنصة',
                    auditable: $setting,
                    oldValues: $changedOld,
                    newValues: $changedNew,
                    isSensitive: true,
                    targetRef: 'Setting: #'.$setting->id
                );
            }
        }

        return $setting->fresh(['updatedBy']);
    }
}
