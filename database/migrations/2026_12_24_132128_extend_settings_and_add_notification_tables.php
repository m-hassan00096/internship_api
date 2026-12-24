<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            // Content & Publishing Standards - Individual Rooms
            $table->unsignedTinyInteger('min_room_images')->default(3)->after('max_comparison_rooms');
            $table->boolean('require_room_item_pricing')->default(true)->after('max_room_images');
            $table->boolean('require_room_dimensions')->default(true)->after('require_room_item_pricing');
            $table->unsignedSmallInteger('min_room_description_length')->default(50)->after('require_room_dimensions');

            // Content & Publishing Standards - Packages & Bundles
            $table->unsignedTinyInteger('min_package_rooms')->default(2)->after('min_room_description_length');
            $table->unsignedTinyInteger('max_package_rooms')->default(6)->after('min_package_rooms');
            $table->string('package_discount_policy', 60)->default('percentage_of_individual_total')->after('max_package_rooms');
            $table->unsignedTinyInteger('min_package_savings_percentage')->default(10)->after('package_discount_policy');
            $table->boolean('show_live_stock_availability')->default(true)->after('min_package_savings_percentage');

            // Media & Technical Specifications
            $table->unsignedTinyInteger('max_room_image_size_mb')->default(8)->after('show_live_stock_availability');
            $table->unsignedSmallInteger('recommended_image_width')->default(1600)->after('max_room_image_size_mb');
            $table->unsignedSmallInteger('recommended_image_height')->default(1200)->after('recommended_image_width');
            $table->unsignedSmallInteger('min_image_width')->default(1024)->after('recommended_image_height');
            $table->unsignedSmallInteger('min_image_height')->default(768)->after('min_image_width');
            $table->string('image_color_space', 50)->default('sRGB Rec. 709')->after('min_image_height');
            $table->string('watermark_policy', 60)->default('block_external_generate_internal')->after('image_color_space');
            $table->json('allowed_image_formats')->nullable()->after('watermark_policy');

            // Moderation & Governance
            $table->string('room_publishing_mode', 40)->default('direct_with_post_audit')->after('allowed_image_formats');
            $table->unsignedSmallInteger('auto_suspend_reports_threshold')->default(5)->after('room_publishing_mode');
            $table->unsignedSmallInteger('auto_suspend_reports_window_hours')->default(48)->after('auto_suspend_reports_threshold');
            $table->boolean('enable_profanity_filter')->default(true)->after('auto_suspend_reports_window_hours');
            $table->json('blocked_keywords')->nullable()->after('enable_profanity_filter');

            // Mail / Delivery Gateway Settings
            $table->string('mail_provider', 100)->default('Amazon SES / High Deliverability')->after('enable_email_notifications');
            $table->string('mail_host', 255)->default('email-smtp.eu-west-1.amazonaws.com:587')->after('mail_provider');
            $table->string('mail_from_name', 100)->default('BaytFolio')->after('mail_host');
            $table->string('mail_from_address', 255)->default('noreply@baytfolio.com')->after('mail_from_name');
            $table->string('mail_encryption_info', 100)->default('TLS 1.3 / DKIM Valid')->after('mail_from_address');
            $table->boolean('mail_gateway_connected')->default(true)->after('mail_encryption_info');
        });

        Schema::create('notification_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('event_key', 80)->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->boolean('push_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('sms_enabled')->default(false);
            $table->string('recipients', 255);
            $table->string('recipient_subtitle', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->json('title');
            $table->json('subject');
            $table->text('email_body');
            $table->text('sms_body')->nullable();
            $table->json('available_variables')->nullable();
            $table->string('sender_name', 100)->default('BaytFolio Enterprise');
            $table->string('sender_email', 255)->default('noreply@baytfolio.com');
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 20)->index();
            $table->string('event_key', 80)->nullable()->index();
            $table->string('title', 255);
            $table->string('subtitle', 255)->nullable();
            $table->string('recipient', 255);
            $table->string('status', 30)->default('delivered')->index();
            $table->string('status_label', 100);
            $table->unsignedSmallInteger('provider_response_code')->default(200);
            $table->timestamp('sent_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('notification_rules');

        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn([
                'min_room_images',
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
                'mail_provider',
                'mail_host',
                'mail_from_name',
                'mail_from_address',
                'mail_encryption_info',
                'mail_gateway_connected',
            ]);
        });
    }
};
