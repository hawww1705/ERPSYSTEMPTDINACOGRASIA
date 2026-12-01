<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('bank_name');
            $table->string('account_number')->nullable();
            $table->string('type')->default('Bank'); // Kas, Bank
            $table->decimal('balance', 16, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 50)->unique();
            $table->date('transaction_date');
            $table->foreignId('bank_account_id')->constrained('bank_accounts');
            $table->string('type'); // Penerimaan, Pembayaran
            $table->string('category'); // Pelunasan Piutang, Pembayaran Hutang, Biaya Operasional, Biaya Produksi, Gaji Karyawan, Lainnya
            $table->decimal('amount', 15, 2);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('journal_number', 50)->unique();
            $table->date('entry_date');
            $table->string('description');
            $table->string('reference_number')->nullable();
            $table->decimal('total_debit', 15, 2)->default(0);
            $table->decimal('total_credit', 15, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->string('account_code', 20);
            $table->string('account_name');
            $table->string('account_type'); // Aset, Kewajiban, Ekuitas, Pendapatan, HPP, Beban
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 30)->unique();
            $table->string('name');
            $table->string('position');
            $table->string('department'); // Produksi, Gudang & Logistik, QC & R&D, Sales & Marketing, Keuangan & Admin, Manajemen
            $table->string('employment_status')->default('Tetap'); // Tetap, Kontrak, Magang
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->date('join_date');
            $table->decimal('base_salary', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('check_in', 10)->nullable();
            $table->string('check_out', 10)->nullable();
            $table->string('status')->default('Hadir'); // Hadir, Terlambat, Izin, Sakit, Cuti, Alpa
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('bank_accounts');
    }
};
