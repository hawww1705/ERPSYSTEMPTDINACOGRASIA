<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('category')->default('Unit'); // Berat, Volume, Unit, Kemasan
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type')->default('Barang Jadi'); // Bahan Baku, Kemasan, Barang Jadi, Karantina
            $table->string('address')->nullable();
            $table->string('pic_name')->nullable();
            $table->string('capacity_note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('category')->default('Bahan Baku');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->unsignedInteger('payment_terms')->default(30);
            $table->string('npwp')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('channel')->default('Modern Trade'); // Modern Trade, Distributor, Online, OEM
            $table->string('sub_channel')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->unsignedInteger('payment_terms')->default(30);
            $table->decimal('credit_limit', 15, 2)->default(100000000);
            $table->boolean('is_oem_partner')->default(false);
            $table->text('oem_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name');
            $table->string('brand')->default('Paquito'); // Paquito, Azano, Shunton, Home Care, OEM
            $table->string('category')->default('Sabun Batang');
            $table->string('aroma_variant')->nullable();
            $table->string('size_spec')->nullable();
            $table->foreignId('unit_id')->constrained('units');
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->decimal('hpp_cost', 15, 2)->default(0);
            $table->decimal('min_stock', 12, 2)->default(100);
            $table->unsignedInteger('shelf_life_months')->default(24);
            $table->boolean('is_oem')->default(false);
            $table->foreignId('oem_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('type')->default('Bahan Baku'); // Bahan Baku, Kemasan
            $table->string('category')->nullable();
            $table->foreignId('unit_id')->constrained('units');
            $table->foreignId('default_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('min_stock', 12, 2)->default(50);
            $table->unsignedInteger('shelf_life_months')->default(18);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
        Schema::dropIfExists('products');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('units');
    }
};
