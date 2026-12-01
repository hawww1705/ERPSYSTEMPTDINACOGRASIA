<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('Admin')->after('email');
            $table->string('department')->nullable()->after('role');
            $table->string('phone')->nullable()->after('department');
            $table->boolean('is_active')->default(true)->after('phone');
        });

        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('PT Dinaco Grasia');
            $table->string('tagline')->default('Consumer Goods & Toll Manufacturing');
            $table->text('address')->nullable();
            $table->string('city')->default('Semarang, Jawa Tengah');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('npwp')->nullable();
            $table->decimal('default_tax_rate', 5, 2)->default(11.00);
            $table->string('bank_info')->nullable();
            $table->timestamps();
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('prefix');
            $table->unsignedInteger('padding')->default(4);
            $table->unsignedBigInteger('current_number')->default(0);
            $table->boolean('include_period')->default(true);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('module');
            $table->string('action');
            $table->string('reference_number')->nullable();
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('erp_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('unique_key')->unique();
            $table->string('type'); // low_stock, near_expiry, overdue_invoice, qc_alert
            $table->string('severity')->default('warning'); // warning, danger, info, success
            $table->string('title');
            $table->text('message');
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_notifications');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('company_settings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'department', 'phone', 'is_active']);
        });
    }
};
