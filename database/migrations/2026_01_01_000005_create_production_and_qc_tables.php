<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_plans', function (Blueprint $table) {
            $table->id();
            $table->string('plan_number', 50)->unique();
            $table->string('period_month', 20);
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('target_qty', 14, 2);
            $table->decimal('produced_qty', 14, 2)->default(0);
            $table->string('priority')->default('Normal'); // Normal, Tinggi, Mendesak
            $table->boolean('is_oem')->default(false);
            $table->foreignId('oem_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('status')->default('Direncanakan'); // Direncanakan, Berjalan, Selesai
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('wo_number', 50)->unique();
            $table->foreignId('production_plan_id')->nullable()->constrained('production_plans')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('bom_id')->nullable()->constrained('boms')->nullOnDelete();
            $table->foreignId('warehouse_material_id')->constrained('warehouses');
            $table->foreignId('warehouse_finished_id')->constrained('warehouses');
            $table->decimal('planned_qty', 14, 2);
            $table->decimal('good_qty', 14, 2)->default(0);
            $table->decimal('reject_qty', 14, 2)->default(0);
            $table->string('batch_number', 60)->unique();
            $table->date('planned_start_date');
            $table->date('planned_end_date')->nullable();
            $table->dateTime('actual_completed_at')->nullable();
            $table->string('status')->default('Draft'); // Draft, Berjalan, QC, Selesai
            $table->boolean('materials_consumed')->default(false);
            $table->boolean('is_oem')->default(false);
            $table->foreignId('oem_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->text('oem_spec')->nullable();
            $table->decimal('estimated_hpp_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('work_order_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials');
            $table->decimal('planned_qty', 14, 4);
            $table->decimal('actual_qty', 14, 4)->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('qc_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('qc_number', 50)->unique();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('batch_number', 60);
            $table->date('inspection_date');
            $table->unsignedInteger('sample_size')->default(10);
            $table->boolean('aroma_pass')->default(true);
            $table->string('aroma_note')->nullable();
            $table->boolean('texture_pass')->default(true);
            $table->string('texture_note')->nullable();
            $table->boolean('weight_pass')->default(true);
            $table->string('weight_measured')->nullable();
            $table->boolean('packaging_pass')->default(true);
            $table->string('packaging_note')->nullable();
            $table->string('status')->default('Menunggu'); // Menunggu, Lolos, Tahan, Ditolak
            $table->string('inspector_name')->nullable();
            $table->text('summary_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qc_inspections');
        Schema::dropIfExists('work_order_materials');
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('production_plans');
    }
};
