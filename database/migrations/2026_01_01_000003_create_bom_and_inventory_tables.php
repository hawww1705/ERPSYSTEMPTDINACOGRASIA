<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('version', 20)->default('v1.0');
            $table->decimal('batch_yield', 12, 2)->default(1000);
            $table->decimal('labor_cost', 15, 2)->default(0);
            $table->decimal('overhead_cost', 15, 2)->default(0);
            $table->decimal('material_cost_total', 15, 2)->default(0);
            $table->decimal('hpp_per_unit', 15, 2)->default(0);
            $table->string('status')->default('Aktif'); // Aktif, Draft, Arsip
            $table->date('effective_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bom_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bom_id')->constrained('boms')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials');
            $table->decimal('quantity', 14, 4);
            $table->decimal('unit_cost_snapshot', 15, 2)->default(0);
            $table->decimal('subtotal_cost', 15, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->string('item_type', 20); // product, material
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->string('batch_number', 60);
            $table->date('manufactured_at')->nullable();
            $table->date('expired_at')->nullable();
            $table->decimal('initial_qty', 14, 2)->default(0);
            $table->decimal('current_qty', 14, 2)->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->string('source_type')->default('OPENING');
            $table->string('source_ref')->nullable();
            $table->string('status')->default('Tersedia'); // Tersedia, Karantina, Habis, Kedaluwarsa
            $table->timestamps();

            $table->index(['item_type', 'product_id', 'warehouse_id']);
            $table->index(['item_type', 'material_id', 'warehouse_id']);
            $table->index('expired_at');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movement_number', 50);
            $table->dateTime('movement_date');
            $table->string('item_type', 20); // product, material
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->foreignId('stock_batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
            $table->string('direction', 10); // IN, OUT
            $table->string('movement_type', 30); // IN_GRN, IN_PRODUCTION, OUT_PRODUCTION, OUT_SALES, TRANSFER_IN, TRANSFER_OUT, OPNAME_ADJ, RETURN_IN
            $table->decimal('quantity', 14, 2);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('balance_after', 14, 2)->default(0);
            $table->string('reference_type')->nullable();
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('opname_number', 50)->unique();
            $table->date('opname_date');
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->string('status')->default('Selesai'); // Draft, Selesai
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('stock_batch_id')->constrained('stock_batches');
            $table->string('item_type', 20);
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->decimal('system_qty', 14, 2);
            $table->decimal('physical_qty', 14, 2);
            $table->decimal('difference_qty', 14, 2);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_batches');
        Schema::dropIfExists('bom_items');
        Schema::dropIfExists('boms');
    }
};
