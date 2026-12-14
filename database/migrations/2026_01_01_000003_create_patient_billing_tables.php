<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('phone', 40)->nullable()->index();
            $table->text('address')->nullable();
            $table->unsignedSmallInteger('age')->nullable();
            $table->string('sex', 12)->nullable();
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('invoice_counters', function (Blueprint $table) {
            $table->string('invoice_date', 10)->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('patient_name', 160);
            $table->string('patient_phone', 40)->nullable();
            $table->text('patient_address')->nullable();
            $table->unsignedSmallInteger('patient_age')->nullable();
            $table->string('patient_sex', 12)->nullable();

            $table->decimal('subtotal', 10, 2)->default(0);
            $table->string('discount_type', 10)->default('fixed');
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('grand_total', 10, 2)->default(0);
            $table->string('payment_method', 20)->default('cash');
            $table->string('payment_status', 20)->default('paid')->index();
            $table->string('status', 20)->default('completed')->index();
            $table->text('notes')->nullable();

            $table->dateTime('billed_at')->index();
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();

            $table->timestamps();

            $table->index(['billed_at', 'status']);
            $table->index('payment_method');
        });

        Schema::create('bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->nullable()->constrained()->nullOnDelete();
            $table->string('test_name', 160);
            $table->string('test_code', 40)->nullable();
            $table->string('category', 120)->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->boolean('performed')->default(false);
            $table->boolean('verified')->default(false);
            $table->boolean('is_billed')->default(false);
            $table->decimal('line_total', 10, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['bill_id', 'performed']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('method', 20)->default('cash');
            $table->string('reference', 80)->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bill_items');
        Schema::dropIfExists('bills');
        Schema::dropIfExists('invoice_counters');
        Schema::dropIfExists('patients');
    }
};
