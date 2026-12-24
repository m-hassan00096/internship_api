<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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

            // Content & Publishing Standards - Individual Rooms
            'minRoomImages' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'maxRoomImages' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'requireRoomItemPricing' => ['sometimes', 'boolean'],
            'requireRoomDimensions' => ['sometimes', 'boolean'],
            'minRoomDescriptionLength' => ['sometimes', 'integer', 'min:0', 'max:2000'],

            // Content & Publishing Standards - Packages & Bundles
            'minPackageRooms' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'maxPackageRooms' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'packageDiscountPolicy' => ['sometimes', 'string', 'in:percentage_of_individual_total,fixed_amount,custom'],
            'minPackageSavingsPercentage' => ['sometimes', 'integer', 'min:0', 'max:90'],
            'showLiveStockAvailability' => ['sometimes', 'boolean'],

            // Media & Technical Specifications
            'maxRoomImageSizeMb' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'recommendedImageWidth' => ['sometimes', 'integer', 'min:200', 'max:8000'],
            'recommendedImageHeight' => ['sometimes', 'integer', 'min:200', 'max:8000'],
            'minImageWidth' => ['sometimes', 'integer', 'min:100', 'max:8000'],
            'minImageHeight' => ['sometimes', 'integer', 'min:100', 'max:8000'],
            'imageColorSpace' => ['sometimes', 'string', 'max:50'],
            'watermarkPolicy' => ['sometimes', 'string', 'in:block_external_generate_internal,allow_custom,none'],
            'allowedImageFormats' => ['sometimes', 'array', 'min:1'],
            'allowedImageFormats.*' => ['required', 'string', 'in:jpg,jpeg,png,webp,heic,heif'],

            // Moderation & Governance
            'roomPublishingMode' => ['sometimes', 'string', 'in:direct_with_post_audit,pre_approval'],
            'autoSuspendReportsThreshold' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'autoSuspendReportsWindowHours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'enableProfanityFilter' => ['sometimes', 'boolean'],
            'blockedKeywords' => ['sometimes', 'array'],
            'blockedKeywords.*' => ['required', 'string', 'max:100'],

            // Security & Delivery Gateways
            'otpExpirySeconds' => ['sometimes', 'integer', 'min:60', 'max:3600'],
            'otpResendCooldownSeconds' => ['sometimes', 'integer', 'min:15', 'max:600'],
            'enableWhatsappNotifications' => ['sometimes', 'boolean'],
            'enableEmailNotifications' => ['sometimes', 'boolean'],
            'mailProvider' => ['sometimes', 'string', 'max:100'],
            'mailHost' => ['sometimes', 'string', 'max:255'],
            'mailFromName' => ['sometimes', 'string', 'max:100'],
            'mailFromAddress' => ['sometimes', 'email', 'max:255'],
            'mailEncryptionInfo' => ['sometimes', 'string', 'max:100'],
            'mailGatewayConnected' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $current = Setting::instance();

            $minRoomImages = (int) $this->input('minRoomImages', $current->min_room_images ?? 3);
            $maxRoomImages = (int) $this->input('maxRoomImages', $current->max_room_images ?? 10);
            if ($minRoomImages > $maxRoomImages) {
                $validator->errors()->add('minRoomImages', __('validation.lte.numeric', [
                    'attribute' => __('admin/settings.attributes.min_room_images'),
                    'value' => $maxRoomImages,
                ]));
            }

            $minPackageRooms = (int) $this->input('minPackageRooms', $current->min_package_rooms ?? 2);
            $maxPackageRooms = (int) $this->input('maxPackageRooms', $current->max_package_rooms ?? 6);
            if ($minPackageRooms > $maxPackageRooms) {
                $validator->errors()->add('minPackageRooms', __('validation.lte.numeric', [
                    'attribute' => __('admin/settings.attributes.min_package_rooms'),
                    'value' => $maxPackageRooms,
                ]));
            }

            $minImageWidth = (int) $this->input('minImageWidth', $current->min_image_width ?? 1024);
            $recommendedImageWidth = (int) $this->input('recommendedImageWidth', $current->recommended_image_width ?? 1600);
            if ($minImageWidth > $recommendedImageWidth) {
                $validator->errors()->add('minImageWidth', __('validation.lte.numeric', [
                    'attribute' => __('admin/settings.attributes.min_image_width'),
                    'value' => $recommendedImageWidth,
                ]));
            }

            $minImageHeight = (int) $this->input('minImageHeight', $current->min_image_height ?? 768);
            $recommendedImageHeight = (int) $this->input('recommendedImageHeight', $current->recommended_image_height ?? 1200);
            if ($minImageHeight > $recommendedImageHeight) {
                $validator->errors()->add('minImageHeight', __('validation.lte.numeric', [
                    'attribute' => __('admin/settings.attributes.min_image_height'),
                    'value' => $recommendedImageHeight,
                ]));
            }
        });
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
            'minRoomImages' => __('admin/settings.attributes.min_room_images'),
            'maxRoomImages' => __('admin/settings.attributes.max_room_images'),
            'requireRoomItemPricing' => __('admin/settings.attributes.require_room_item_pricing'),
            'requireRoomDimensions' => __('admin/settings.attributes.require_room_dimensions'),
            'minRoomDescriptionLength' => __('admin/settings.attributes.min_room_description_length'),
            'minPackageRooms' => __('admin/settings.attributes.min_package_rooms'),
            'maxPackageRooms' => __('admin/settings.attributes.max_package_rooms'),
            'packageDiscountPolicy' => __('admin/settings.attributes.package_discount_policy'),
            'minPackageSavingsPercentage' => __('admin/settings.attributes.min_package_savings_percentage'),
            'showLiveStockAvailability' => __('admin/settings.attributes.show_live_stock_availability'),
            'maxRoomImageSizeMb' => __('admin/settings.attributes.max_room_image_size_mb'),
            'recommendedImageWidth' => __('admin/settings.attributes.recommended_image_width'),
            'recommendedImageHeight' => __('admin/settings.attributes.recommended_image_height'),
            'minImageWidth' => __('admin/settings.attributes.min_image_width'),
            'minImageHeight' => __('admin/settings.attributes.min_image_height'),
            'imageColorSpace' => __('admin/settings.attributes.image_color_space'),
            'watermarkPolicy' => __('admin/settings.attributes.watermark_policy'),
            'allowedImageFormats' => __('admin/settings.attributes.allowed_image_formats'),
            'roomPublishingMode' => __('admin/settings.attributes.room_publishing_mode'),
            'autoSuspendReportsThreshold' => __('admin/settings.attributes.auto_suspend_reports_threshold'),
            'autoSuspendReportsWindowHours' => __('admin/settings.attributes.auto_suspend_reports_window_hours'),
            'enableProfanityFilter' => __('admin/settings.attributes.enable_profanity_filter'),
            'blockedKeywords' => __('admin/settings.attributes.blocked_keywords'),
            'otpExpirySeconds' => __('admin/settings.attributes.otp_expiry_seconds'),
            'otpResendCooldownSeconds' => __('admin/settings.attributes.otp_resend_cooldown_seconds'),
            'enableWhatsappNotifications' => __('admin/settings.attributes.enable_whatsapp_notifications'),
            'enableEmailNotifications' => __('admin/settings.attributes.enable_email_notifications'),
            'mailProvider' => __('admin/settings.attributes.mail_provider'),
            'mailHost' => __('admin/settings.attributes.mail_host'),
            'mailFromName' => __('admin/settings.attributes.mail_from_name'),
            'mailFromAddress' => __('admin/settings.attributes.mail_from_address'),
            'mailEncryptionInfo' => __('admin/settings.attributes.mail_encryption_info'),
            'mailGatewayConnected' => __('admin/settings.attributes.mail_gateway_connected'),
        ];
    }
}
