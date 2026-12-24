<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('manage settings');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'platformName' => ['sometimes', 'array'],
            'platformName.ar' => ['sometimes', 'required', 'string', 'max:150'],
            'platformName.en' => ['sometimes', 'required', 'string', 'max:150'],
            'platformTagline' => ['sometimes', 'nullable', 'array'],
            'platformTagline.ar' => ['nullable', 'string', 'max:255'],
            'platformTagline.en' => ['nullable', 'string', 'max:255'],
            'supportEmail' => ['sometimes', 'nullable', 'email', 'max:255'],
            'supportPhone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'defaultLocale' => ['sometimes', 'required', 'string', 'in:ar,en'],
            'defaultCurrency' => ['sometimes', 'required', 'string', 'in:EGP,SAR,AED,USD'],
            'defaultContractMonths' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'contractRenewalAlertDays' => ['sometimes', 'integer', 'min:1', 'max:180'],
            'defaultRoomPromotionDailyPrice' => ['sometimes', 'numeric', 'min:0', 'max:100000'],
            'maintenanceMode' => ['sometimes', 'boolean'],
            'maintenanceMessage' => ['sometimes', 'nullable', 'array'],
            'maintenanceMessage.ar' => ['nullable', 'string', 'max:500'],
            'maintenanceMessage.en' => ['nullable', 'string', 'max:500'],
            'allowClientRegistration' => ['sometimes', 'boolean'],
            'allowVendorRegistration' => ['sometimes', 'boolean'],
            'requireAdminReviewBeforeActivation' => ['sometimes', 'boolean'],
            'autoApproveReviews' => ['sometimes', 'boolean'],
            'maxComparisonRooms' => ['sometimes', 'integer', 'min:2', 'max:10'],
            'maxRoomImages' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'otpExpirySeconds' => ['sometimes', 'integer', 'min:60', 'max:3600'],
            'otpResendCooldownSeconds' => ['sometimes', 'integer', 'min:15', 'max:600'],
            'enableWhatsappNotifications' => ['sometimes', 'boolean'],
            'enableEmailNotifications' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'platformName.ar' => __('admin/settings.attributes.platform_name_ar'),
            'platformName.en' => __('admin/settings.attributes.platform_name_en'),
            'platformTagline.ar' => __('admin/settings.attributes.platform_tagline_ar'),
            'platformTagline.en' => __('admin/settings.attributes.platform_tagline_en'),
            'supportEmail' => __('admin/settings.attributes.support_email'),
            'supportPhone' => __('admin/settings.attributes.support_phone'),
            'defaultLocale' => __('admin/settings.attributes.default_locale'),
            'defaultCurrency' => __('admin/settings.attributes.default_currency'),
            'defaultContractMonths' => __('admin/settings.attributes.default_contract_months'),
            'contractRenewalAlertDays' => __('admin/settings.attributes.contract_renewal_alert_days'),
            'defaultRoomPromotionDailyPrice' => __('admin/settings.attributes.default_room_promotion_daily_price'),
            'maintenanceMode' => __('admin/settings.attributes.maintenance_mode'),
            'maintenanceMessage.ar' => __('admin/settings.attributes.maintenance_message_ar'),
            'maintenanceMessage.en' => __('admin/settings.attributes.maintenance_message_en'),
            'allowClientRegistration' => __('admin/settings.attributes.allow_client_registration'),
            'allowVendorRegistration' => __('admin/settings.attributes.allow_vendor_registration'),
            'requireAdminReviewBeforeActivation' => __('admin/settings.attributes.require_admin_review_before_activation'),
            'autoApproveReviews' => __('admin/settings.attributes.auto_approve_reviews'),
            'maxComparisonRooms' => __('admin/settings.attributes.max_comparison_rooms'),
            'maxRoomImages' => __('admin/settings.attributes.max_room_images'),
            'otpExpirySeconds' => __('admin/settings.attributes.otp_expiry_seconds'),
            'otpResendCooldownSeconds' => __('admin/settings.attributes.otp_resend_cooldown_seconds'),
            'enableWhatsappNotifications' => __('admin/settings.attributes.enable_whatsapp_notifications'),
            'enableEmailNotifications' => __('admin/settings.attributes.enable_email_notifications'),
        ];
    }
}
