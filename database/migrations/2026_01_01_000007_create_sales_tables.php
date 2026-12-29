<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->nullable();
            $table->foreignId('bird_id')->nullable()->references('id')->on('birds')->nullOnDelete();
            $table->foreignId('member_id')->nullable()->references('id')->on('members')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->references('id')->on('branches')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->default(0);
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->date('sale_date');
            $table->foreignId('approved_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('approved');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->references('id')->on('sales')->cascadeOnDelete();
            $table->foreignId('bird_id')->references('id')->on('birds')->cascadeOnDelete();
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->references('id')->on('sales')->cascadeOnDelete();
            $table->string('receipt_number', 50);
            $table->date('payment_date');
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('payment_method', 50)->default('cash');
            $table->string('reference', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
