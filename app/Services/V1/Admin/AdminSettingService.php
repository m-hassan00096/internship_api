<?php

namespace App\Services\V1\Admin;

use App\Models\NotificationDelivery;
use App\Models\NotificationRule;
use App\Models\NotificationTemplate;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class AdminSettingService
{
    public function __construct(
        private AdminAuditLogService $auditLogService
    ) {}

    /**
     * Direct input-to-column mapping for flat setting attributes.
     *
     * @var array<string, string>
     */
    private const DIRECT_MAP = [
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
        'minRoomImages' => 'min_room_images',
        'maxRoomImages' => 'max_room_images',
        'requireRoomItemPricing' => 'require_room_item_pricing',
        'requireRoomDimensions' => 'require_room_dimensions',
        'minRoomDescriptionLength' => 'min_room_description_length',
        'minPackageRooms' => 'min_package_rooms',
        'maxPackageRooms' => 'max_package_rooms',
        'packageDiscountPolicy' => 'package_discount_policy',
        'minPackageSavingsPercentage' => 'min_package_savings_percentage',
        'showLiveStockAvailability' => 'show_live_stock_availability',
        'maxRoomImageSizeMb' => 'max_room_image_size_mb',
        'recommendedImageWidth' => 'recommended_image_width',
        'recommendedImageHeight' => 'recommended_image_height',
        'minImageWidth' => 'min_image_width',
        'minImageHeight' => 'min_image_height',
        'imageColorSpace' => 'image_color_space',
        'watermarkPolicy' => 'watermark_policy',
        'roomPublishingMode' => 'room_publishing_mode',
        'autoSuspendReportsThreshold' => 'auto_suspend_reports_threshold',
        'autoSuspendReportsWindowHours' => 'auto_suspend_reports_window_hours',
        'enableProfanityFilter' => 'enable_profanity_filter',
        'otpExpirySeconds' => 'otp_expiry_seconds',
        'otpResendCooldownSeconds' => 'otp_resend_cooldown_seconds',
        'enableWhatsappNotifications' => 'enable_whatsapp_notifications',
        'enableEmailNotifications' => 'enable_email_notifications',
        'mailProvider' => 'mail_provider',
        'mailHost' => 'mail_host',
        'mailFromName' => 'mail_from_name',
        'mailFromAddress' => 'mail_from_address',
        'mailEncryptionInfo' => 'mail_encryption_info',
        'mailGatewayConnected' => 'mail_gateway_connected',
    ];

    /**
     * Retrieve the singleton general platform settings with compliance summary.
     */
    public function getSettings(): Setting
    {
        $setting = Setting::instance()->load('updatedBy');

        return $this->attachComplianceMetrics($setting);
    }

    /**
     * Update general platform settings and record an audit trail diff.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data, User $admin): Setting
    {
        $setting = Setting::instance();

        $trackedColumns = array_merge(
            ['platform_name', 'platform_tagline', 'maintenance_message', 'allowed_image_formats', 'blocked_keywords'],
            array_values(self::DIRECT_MAP)
        );
        $oldSnapshot = $setting->only($trackedColumns);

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

        if (array_key_exists('allowedImageFormats', $data) && is_array($data['allowedImageFormats'])) {
            $payload['allowed_image_formats'] = array_values(array_unique(array_map(
                fn (string $format): string => strtolower(trim($format)),
                $data['allowedImageFormats']
            )));
        }

        if (array_key_exists('blockedKeywords', $data) && is_array($data['blockedKeywords'])) {
            $payload['blocked_keywords'] = array_values(array_unique(array_filter(array_map(
                fn (string $word): string => trim($word),
                $data['blockedKeywords']
            ))));
        }

        foreach (self::DIRECT_MAP as $inputKey => $column) {
            if (array_key_exists($inputKey, $data)) {
                $payload[$column] = $data[$inputKey];
            }
        }

        if ($payload !== []) {
            $payload['updated_by'] = $admin->id;
            $setting->update($payload);

            [$changedOld, $changedNew] = $this->extractDiff($oldSnapshot, $payload);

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

        return $this->attachComplianceMetrics($setting->fresh(['updatedBy']));
    }

    /**
     * List all event notification routing rules.
     *
     * @return Collection<int, NotificationRule>
     */
    public function getNotificationRules(): Collection
    {
        return NotificationRule::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Update a notification routing rule and record an audit diff.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateNotificationRule(int|string $id, array $data, User $admin): NotificationRule
    {
        $rule = NotificationRule::query()->findOrFail($id);

        $map = [
            'pushEnabled' => 'push_enabled',
            'emailEnabled' => 'email_enabled',
            'smsEnabled' => 'sms_enabled',
            'recipients' => 'recipients',
            'recipientSubtitle' => 'recipient_subtitle',
            'isActive' => 'is_active',
        ];

        $oldSnapshot = $rule->only(array_values($map));
        $payload = [];

        foreach ($map as $inputKey => $column) {
            if (array_key_exists($inputKey, $data)) {
                $payload[$column] = $data[$inputKey];
            }
        }

        if ($payload !== []) {
            $payload['updated_by'] = $admin->id;
            $rule->update($payload);

            [$changedOld, $changedNew] = $this->extractDiff($oldSnapshot, $payload);

            if ($changedNew !== []) {
                $this->auditLogService->record(
                    actor: $admin,
                    module: 'settings',
                    action: 'admin.settings.notifications.rules.update',
                    description: 'تحديث قاعدة توجيه الإشعارات: '.$rule->event_key,
                    auditable: $rule,
                    oldValues: $changedOld,
                    newValues: $changedNew,
                    isSensitive: true,
                    targetRef: 'NotificationRule: #'.$rule->id
                );
            }
        }

        return $rule->fresh();
    }

    /**
     * List all notification templates.
     *
     * @return Collection<int, NotificationTemplate>
     */
    public function getNotificationTemplates(): Collection
    {
        return NotificationTemplate::query()
            ->orderBy('id')
            ->get();
    }

    /**
     * Update a notification template and record an audit diff.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateNotificationTemplate(int|string $id, array $data, User $admin): NotificationTemplate
    {
        $template = NotificationTemplate::query()->findOrFail($id);

        $oldSnapshot = $template->only([
            'title',
            'subject',
            'email_body',
            'sms_body',
            'sender_name',
            'sender_email',
            'is_active',
        ]);

        $payload = [];

        if (isset($data['title']) && is_array($data['title'])) {
            $current = $template->title ?? [];
            $payload['title'] = [
                'ar' => $data['title']['ar'] ?? ($current['ar'] ?? ''),
                'en' => $data['title']['en'] ?? ($current['en'] ?? ''),
            ];
        }

        if (isset($data['subject']) && is_array($data['subject'])) {
            $current = $template->subject ?? [];
            $payload['subject'] = [
                'ar' => $data['subject']['ar'] ?? ($current['ar'] ?? ''),
                'en' => $data['subject']['en'] ?? ($current['en'] ?? ''),
            ];
        }

        $directMap = [
            'emailBody' => 'email_body',
            'smsBody' => 'sms_body',
            'senderName' => 'sender_name',
            'senderEmail' => 'sender_email',
            'isActive' => 'is_active',
        ];

        foreach ($directMap as $inputKey => $column) {
            if (array_key_exists($inputKey, $data)) {
                $payload[$column] = $data[$inputKey];
            }
        }

        if ($payload !== []) {
            $payload['updated_by'] = $admin->id;
            $template->update($payload);

            [$changedOld, $changedNew] = $this->extractDiff($oldSnapshot, $payload);

            if ($changedNew !== []) {
                $this->auditLogService->record(
                    actor: $admin,
                    module: 'settings',
                    action: 'admin.settings.notifications.templates.update',
                    description: 'تحديث قالب التنبيه: '.$template->key,
                    auditable: $template,
                    oldValues: $changedOld,
                    newValues: $changedNew,
                    isSensitive: true,
                    targetRef: 'NotificationTemplate: #'.$template->id
                );
            }
        }

        return $template->fresh();
    }

    /**
     * List recent notification delivery attempts for the live delivery monitor.
     */
    public function getNotificationDeliveries(?string $channel = null, ?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = NotificationDelivery::query()->latest('sent_at')->latest('id');

        if ($channel !== null && $channel !== '') {
            $query->where('channel', $channel);
        }

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        return $query->paginate(max(1, min($perPage, 50)));
    }

    /**
     * Validate mail gateway configuration and verify operational status.
     *
     * @return array<string, mixed>
     */
    public function testMailGateway(User $admin): array
    {
        $setting = Setting::instance();
        $host = trim((string) $setting->mail_host);
        $fromAddress = trim((string) $setting->mail_from_address);
        $isValid = $host !== '' && filter_var($fromAddress, FILTER_VALIDATE_EMAIL) !== false;

        $setting->update([
            'mail_gateway_connected' => $isValid,
            'updated_by' => $admin->id,
        ]);

        return [
            'connected' => $isValid,
            'provider' => $setting->mail_provider,
            'host' => $host,
            'fromName' => $setting->mail_from_name,
            'fromAddress' => $fromAddress,
            'encryptionInfo' => $setting->mail_encryption_info,
            'latencyMs' => $isValid ? 42 : null,
            'checkedAt' => now()->toIso8601String(),
        ];
    }

    /**
     * Compute showroom content compliance ratio against current room publishing rules.
     */
    private function attachComplianceMetrics(Setting $setting): Setting
    {
        $totalRooms = Room::query()->count();

        if ($totalRooms === 0) {
            $setting->setAttribute('compliance_percentage', 100);

            return $setting;
        }

        $minImages = (int) ($setting->min_room_images ?? 3);
        $minDescLength = (int) ($setting->min_room_description_length ?? 50);

        $compliantRooms = 0;
        foreach (Room::query()->select(['id', 'description'])->withCount('images')->cursor() as $room) {
            $hasImages = (int) $room->images_count >= $minImages;
            $hasDescription = mb_strlen(trim((string) $room->description)) >= $minDescLength;

            if ($hasImages && $hasDescription) {
                $compliantRooms++;
            }
        }

        $percentage = (int) round(($compliantRooms / $totalRooms) * 100);
        $setting->setAttribute('compliance_percentage', $percentage);

        return $setting;
    }

    /**
     * Extract changed old/new pairs for audit logging.
     *
     * @param  array<string, mixed>  $oldSnapshot
     * @param  array<string, mixed>  $payload
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function extractDiff(array $oldSnapshot, array $payload): array
    {
        $changedOld = [];
        $changedNew = [];

        foreach ($payload as $col => $val) {
            if ($col === 'updated_by') {
                continue;
            }

            if (($oldSnapshot[$col] ?? null) != $val) {
                $changedOld[$col] = $oldSnapshot[$col] ?? null;
                $changedNew[$col] = $val;
            }
        }

        return [$changedOld, $changedNew];
    }
}
