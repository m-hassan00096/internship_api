<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Setting
 */
class AdminSettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $blockedKeywords = array_values($this->blocked_keywords ?? []);
        $recommendedWidth = (int) ($this->recommended_image_width ?? 1600);
        $recommendedHeight = (int) ($this->recommended_image_height ?? 1200);
        $minWidth = (int) ($this->min_image_width ?? 1024);
        $minHeight = (int) ($this->min_image_height ?? 768);
        $maxImageSizeMb = (int) ($this->max_room_image_size_mb ?? 8);
        $colorSpace = $this->image_color_space ?? 'sRGB Rec. 709';

        return [
            'id' => (int) $this->id,
            'platformName' => [
                'ar' => $this->platform_name['ar'] ?? 'BaytFolio — بيت فوليو',
                'en' => $this->platform_name['en'] ?? 'BaytFolio Platform',
            ],
            'platformTagline' => [
                'ar' => $this->platform_tagline['ar'] ?? '',
                'en' => $this->platform_tagline['en'] ?? '',
            ],
            'supportEmail' => $this->support_email,
            'supportPhone' => $this->support_phone,
            'defaultLocale' => $this->default_locale,
            'defaultCurrency' => $this->default_currency ?? 'EGP',
            'defaultContractMonths' => (int) ($this->default_contract_months ?? 12),
            'contractRenewalAlertDays' => (int) ($this->contract_renewal_alert_days ?? 30),
            'defaultRoomPromotionDailyPrice' => (float) ($this->default_room_promotion_daily_price ?? 200),
            'maintenanceMode' => (bool) $this->maintenance_mode,
            'maintenanceMessage' => [
                'ar' => $this->maintenance_message['ar'] ?? '',
                'en' => $this->maintenance_message['en'] ?? '',
            ],
            'allowClientRegistration' => (bool) $this->allow_client_registration,
            'allowVendorRegistration' => (bool) $this->allow_vendor_registration,
            'requireAdminReviewBeforeActivation' => (bool) ($this->require_admin_review_before_activation ?? true),
            'autoApproveReviews' => (bool) $this->auto_approve_reviews,
            'maxComparisonRooms' => (int) $this->max_comparison_rooms,

            // Content & Publishing Standards - Individual Rooms
            'minRoomImages' => (int) ($this->min_room_images ?? 3),
            'maxRoomImages' => (int) ($this->max_room_images ?? 10),
            'requireRoomItemPricing' => (bool) ($this->require_room_item_pricing ?? true),
            'requireRoomDimensions' => (bool) ($this->require_room_dimensions ?? true),
            'minRoomDescriptionLength' => (int) ($this->min_room_description_length ?? 50),

            // Content & Publishing Standards - Packages & Bundles
            'minPackageRooms' => (int) ($this->min_package_rooms ?? 2),
            'maxPackageRooms' => (int) ($this->max_package_rooms ?? 6),
            'packageDiscountPolicy' => $this->package_discount_policy ?? 'percentage_of_individual_total',
            'minPackageSavingsPercentage' => (int) ($this->min_package_savings_percentage ?? 10),
            'showLiveStockAvailability' => (bool) ($this->show_live_stock_availability ?? true),

            // Media & Technical Specifications
            'maxRoomImageSizeMb' => $maxImageSizeMb,
            'recommendedImageWidth' => $recommendedWidth,
            'recommendedImageHeight' => $recommendedHeight,
            'minImageWidth' => $minWidth,
            'minImageHeight' => $minHeight,
            'imageColorSpace' => $colorSpace,
            'watermarkPolicy' => $this->watermark_policy ?? 'block_external_generate_internal',
            'allowedImageFormats' => array_values($this->allowed_image_formats ?? ['jpg', 'jpeg', 'png', 'webp']),

            // Moderation & Governance
            'roomPublishingMode' => $this->room_publishing_mode ?? 'direct_with_post_audit',
            'autoSuspendReportsThreshold' => (int) ($this->auto_suspend_reports_threshold ?? 5),
            'autoSuspendReportsWindowHours' => (int) ($this->auto_suspend_reports_window_hours ?? 48),
            'enableProfanityFilter' => (bool) ($this->enable_profanity_filter ?? true),
            'blockedKeywords' => $blockedKeywords,
            'blockedKeywordsCount' => count($blockedKeywords),

            // Side summary metrics card for Content Standards UI
            'contentCompliance' => [
                'compliancePercentage' => (int) ($this->getAttribute('compliance_percentage') ?? 100),
                'recommendedResolution' => "{$recommendedWidth} × {$recommendedHeight} px",
                'aspectRatio' => '4:3',
                'minResolution' => "{$minWidth} × {$minHeight} px",
                'colorSpace' => $colorSpace,
                'maxFileSizeMb' => $maxImageSizeMb,
            ],

            // Security & Delivery Gateways
            'otpExpirySeconds' => (int) $this->otp_expiry_seconds,
            'otpResendCooldownSeconds' => (int) $this->otp_resend_cooldown_seconds,
            'enableWhatsappNotifications' => (bool) ($this->enable_whatsapp_notifications ?? true),
            'enableEmailNotifications' => (bool) ($this->enable_email_notifications ?? true),
            'mailProvider' => $this->mail_provider ?? 'Amazon SES / High Deliverability',
            'mailHost' => $this->mail_host ?? 'email-smtp.eu-west-1.amazonaws.com:587',
            'mailFromName' => $this->mail_from_name ?? 'BaytFolio',
            'mailFromAddress' => $this->mail_from_address ?? 'noreply@baytfolio.com',
            'mailEncryptionInfo' => $this->mail_encryption_info ?? 'TLS 1.3 / DKIM Valid',
            'mailGatewayConnected' => (bool) ($this->mail_gateway_connected ?? true),

            'updatedBy' => $this->whenLoaded('updatedBy', function (): ?array {
                if (! $this->updatedBy) {
                    return null;
                }

                return [
                    'id' => (int) $this->updatedBy->id,
                    'name' => $this->updatedBy->name,
                    'email' => $this->updatedBy->email,
                ];
            }),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
