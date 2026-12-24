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
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->json('platform_name');
            $table->json('platform_tagline')->nullable();
            $table->string('support_email')->nullable();
            $table->string('support_phone', 50)->nullable();
            $table->string('default_locale', 5)->default('ar');
            $table->boolean('maintenance_mode')->default(false);
            $table->json('maintenance_message')->nullable();
            $table->boolean('allow_client_registration')->default(true);
            $table->boolean('allow_vendor_registration')->default(true);
            $table->boolean('auto_approve_reviews')->default(false);
            $table->unsignedTinyInteger('max_comparison_rooms')->default(4);
            $table->unsignedInteger('otp_expiry_seconds')->default(600);
            $table->unsignedInteger('otp_resend_cooldown_seconds')->default(60);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
