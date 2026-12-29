<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->references('id')->on('chart_of_accounts')->nullOnDelete();
            $table->string('account_code', 30)->unique();
            $table->string('account_name', 150);
            $table->string('account_group', 100);
            $table->enum('account_class', ['Asset', 'Liability', 'Equity', 'Income', 'Expense']);
            $table->enum('normal_balance', ['Debit', 'Credit']);
            $table->text('description')->nullable();
            $table->decimal('opening_balance', 18, 2)->default(0);
            $table->decimal('current_balance', 18, 2)->default(0);
            $table->foreignId('branch_id')->nullable()->references('id')->on('branches')->nullOnDelete();
            $table->boolean('is_bank_account')->default(false);
            $table->boolean('is_cash_account')->default(false);
            $table->boolean('is_mobile_money')->default(false);
            $table->boolean('allow_posting')->default(true);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
        });

        Schema::create('ledgers', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->string('reference_no', 80);
            $table->string('source_type', 50);
            $table->unsignedBigInteger('source_id');
            $table->foreignId('chart_account_id')->references('id')->on('chart_of_accounts');
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->text('description')->nullable();
            $table->foreignId('branch_id')->nullable()->references('id')->on('branches')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreignId('sender_user_id')->references('id')->on('users');
            $table->foreignId('receiver_user_id')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('email_settings', function (Blueprint $table) {
            $table->id();
            $table->string('smtp_host', 255);
            $table->integer('smtp_port')->default(587);
            $table->string('smtp_user', 255);
            $table->string('smtp_password', 255);
            $table->enum('smtp_secure', ['tls', 'ssl', 'none'])->default('tls');
            $table->string('from_email', 255);
            $table->string('from_name', 255);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_settings');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('ledgers');
        Schema::dropIfExists('chart_of_accounts');
    }
};
