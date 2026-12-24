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
            'maxRoomImages' => (int) ($this->max_room_images ?? 10),
            'otpExpirySeconds' => (int) $this->otp_expiry_seconds,
            'otpResendCooldownSeconds' => (int) $this->otp_resend_cooldown_seconds,
            'enableWhatsappNotifications' => (bool) ($this->enable_whatsapp_notifications ?? true),
            'enableEmailNotifications' => (bool) ($this->enable_email_notifications ?? true),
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
