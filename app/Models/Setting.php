<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    protected $fillable = [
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
        'min_room_images',
        'max_room_images',
        'require_room_item_pricing',
        'require_room_dimensions',
        'min_room_description_length',
        'min_package_rooms',
        'max_package_rooms',
        'package_discount_policy',
        'min_package_savings_percentage',
        'show_live_stock_availability',
        'max_room_image_size_mb',
        'recommended_image_width',
        'recommended_image_height',
        'min_image_width',
        'min_image_height',
        'image_color_space',
        'watermark_policy',
        'allowed_image_formats',
        'room_publishing_mode',
        'auto_suspend_reports_threshold',
        'auto_suspend_reports_window_hours',
        'enable_profanity_filter',
        'blocked_keywords',
        'otp_expiry_seconds',
        'otp_resend_cooldown_seconds',
        'enable_whatsapp_notifications',
        'enable_email_notifications',
        'mail_provider',
        'mail_host',
        'mail_from_name',
        'mail_from_address',
        'mail_encryption_info',
        'mail_gateway_connected',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform_name' => 'array',
            'platform_tagline' => 'array',
            'default_contract_months' => 'integer',
            'contract_renewal_alert_days' => 'integer',
            'default_room_promotion_daily_price' => 'float',
            'maintenance_mode' => 'boolean',
            'maintenance_message' => 'array',
            'allow_client_registration' => 'boolean',
            'allow_vendor_registration' => 'boolean',
            'require_admin_review_before_activation' => 'boolean',
            'auto_approve_reviews' => 'boolean',
            'max_comparison_rooms' => 'integer',
            'min_room_images' => 'integer',
            'max_room_images' => 'integer',
            'require_room_item_pricing' => 'boolean',
            'require_room_dimensions' => 'boolean',
            'min_room_description_length' => 'integer',
            'min_package_rooms' => 'integer',
            'max_package_rooms' => 'integer',
            'min_package_savings_percentage' => 'integer',
            'show_live_stock_availability' => 'boolean',
            'max_room_image_size_mb' => 'integer',
            'recommended_image_width' => 'integer',
            'recommended_image_height' => 'integer',
            'min_image_width' => 'integer',
            'min_image_height' => 'integer',
            'allowed_image_formats' => 'array',
            'auto_suspend_reports_threshold' => 'integer',
            'auto_suspend_reports_window_hours' => 'integer',
            'enable_profanity_filter' => 'boolean',
            'blocked_keywords' => 'array',
            'otp_expiry_seconds' => 'integer',
            'otp_resend_cooldown_seconds' => 'integer',
            'enable_whatsapp_notifications' => 'boolean',
            'enable_email_notifications' => 'boolean',
            'mail_gateway_connected' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Singleton helper to get or initialize general platform settings.
     */
    public static function instance(): self
    {
        return static::firstOrCreate([], [
            'platform_name' => [
                'ar' => 'BaytFolio — بيت فوليو',
                'en' => 'BaytFolio Platform',
            ],
            'platform_tagline' => [
                'ar' => 'المنصة الأولى لمعارض الأثاث والغرف الجاهزة',
                'en' => 'Premier Furniture Showrooms & Ready Rooms Platform',
            ],
            'support_email' => 'support@baytfolio.com',
            'support_phone' => '+20 2 3344 5566',
            'default_locale' => 'ar',
            'default_currency' => 'EGP',
            'default_contract_months' => 12,
            'contract_renewal_alert_days' => 30,
            'default_room_promotion_daily_price' => 200.00,
            'maintenance_mode' => false,
            'maintenance_message' => [
                'ar' => 'نعمل حالياً على تحديث المنصة وسنعود قريباً.',
                'en' => 'We are currently performing scheduled maintenance and will be back shortly.',
            ],
            'allow_client_registration' => true,
            'allow_vendor_registration' => true,
            'require_admin_review_before_activation' => true,
            'auto_approve_reviews' => false,
            'max_comparison_rooms' => 4,
            'min_room_images' => 3,
            'max_room_images' => 10,
            'require_room_item_pricing' => true,
            'require_room_dimensions' => true,
            'min_room_description_length' => 50,
            'min_package_rooms' => 2,
            'max_package_rooms' => 6,
            'package_discount_policy' => 'percentage_of_individual_total',
            'min_package_savings_percentage' => 10,
            'show_live_stock_availability' => true,
            'max_room_image_size_mb' => 8,
            'recommended_image_width' => 1600,
            'recommended_image_height' => 1200,
            'min_image_width' => 1024,
            'min_image_height' => 768,
            'image_color_space' => 'sRGB Rec. 709',
            'watermark_policy' => 'block_external_generate_internal',
            'allowed_image_formats' => ['jpg', 'jpeg', 'png', 'webp'],
            'room_publishing_mode' => 'direct_with_post_audit',
            'auto_suspend_reports_threshold' => 5,
            'auto_suspend_reports_window_hours' => 48,
            'enable_profanity_filter' => true,
            'blocked_keywords' => ['واتساب', 'تواصل خاص', 'خصم خارجي', 'whatsapp', 'http://', 'https://'],
            'otp_expiry_seconds' => 600,
            'otp_resend_cooldown_seconds' => 60,
            'enable_whatsapp_notifications' => true,
            'enable_email_notifications' => true,
            'mail_provider' => 'Amazon SES / High Deliverability',
            'mail_host' => 'email-smtp.eu-west-1.amazonaws.com:587',
            'mail_from_name' => 'BaytFolio',
            'mail_from_address' => 'noreply@baytfolio.com',
            'mail_encryption_info' => 'TLS 1.3 / DKIM Valid',
            'mail_gateway_connected' => true,
        ]);
    }
}
