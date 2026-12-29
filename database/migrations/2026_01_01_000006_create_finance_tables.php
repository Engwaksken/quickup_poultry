<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('donor_name', 100);
            $table->string('donor_contact', 100)->nullable();
            $table->foreignId('bird_id')->nullable()->references('id')->on('birds')->nullOnDelete();
            $table->foreignId('member_id')->nullable()->references('id')->on('members')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->references('id')->on('branches')->nullOnDelete();
            $table->decimal('amount', 10, 2)->default(0);
            $table->date('donation_date');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->references('id')->on('branches')->nullOnDelete();
            $table->enum('category', ['bird_acquisition', 'feed', 'veterinary', 'labor', 'system', 'training', 'monitoring', 'other']);
            $table->decimal('amount', 10, 2);
            $table->text('description')->nullable();
            $table->date('expense_date');
            $table->foreignId('recorded_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->string('investor_name', 100);
            $table->string('investor_contact', 100)->nullable();
            $table->foreignId('bird_id')->nullable()->references('id')->on('birds')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->references('id')->on('branches')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('investment_date');
            $table->date('return_date')->nullable();
            $table->enum('status', ['active', 'returned', 'withdrawn'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('membership_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->references('id')->on('members')->nullOnDelete();
            $table->decimal('amount', 10, 2)->default(50000);
            $table->date('payment_date');
            $table->integer('year')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('grazing_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bird_id')->nullable()->references('id')->on('birds')->nullOnDelete();
            $table->foreignId('member_id')->nullable()->references('id')->on('members')->nullOnDelete();
            $table->decimal('amount', 10, 2)->default(20000);
            $table->date('payment_date');
            $table->integer('year')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grazing_fees');
        Schema::dropIfExists('membership_fees');
        Schema::dropIfExists('investments');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('donations');
    }
};
