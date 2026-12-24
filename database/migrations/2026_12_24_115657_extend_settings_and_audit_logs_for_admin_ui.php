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
            $table->string('default_currency', 10)->default('EGP')->after('default_locale');
            $table->unsignedSmallInteger('default_contract_months')->default(12)->after('default_currency');
            $table->unsignedSmallInteger('contract_renewal_alert_days')->default(30)->after('default_contract_months');
            $table->decimal('default_room_promotion_daily_price', 10, 2)->default(200.00)->after('contract_renewal_alert_days');
            $table->boolean('require_admin_review_before_activation')->default(true)->after('allow_vendor_registration');
            $table->unsignedTinyInteger('max_room_images')->default(10)->after('max_comparison_rooms');
            $table->boolean('enable_whatsapp_notifications')->default(true)->after('otp_resend_cooldown_seconds');
            $table->boolean('enable_email_notifications')->default(true)->after('enable_whatsapp_notifications');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->boolean('is_sensitive')->default(false)->after('description');
            $table->unsignedSmallInteger('status_code')->default(200)->after('is_sensitive');
            $table->string('target_ref', 150)->nullable()->after('auditable_id');
            $table->string('signature_hash', 80)->nullable()->after('user_agent');

            $table->index(['is_sensitive', 'created_at']);
            $table->index(['status_code', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex(['is_sensitive', 'created_at']);
            $table->dropIndex(['status_code', 'created_at']);
            $table->dropColumn(['is_sensitive', 'status_code', 'target_ref', 'signature_hash']);
        });

        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn([
                'default_currency',
                'default_contract_months',
                'contract_renewal_alert_days',
                'default_room_promotion_daily_price',
                'require_admin_review_before_activation',
                'max_room_images',
                'enable_whatsapp_notifications',
                'enable_email_notifications',
            ]);
        });
    }
};
