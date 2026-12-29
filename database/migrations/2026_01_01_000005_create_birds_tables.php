<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('birds', function (Blueprint $table) {
            $table->id();
            $table->string('tag_number', 30)->unique();
            $table->string('photo', 255)->nullable();
            $table->decimal('weight', 10, 2)->default(0);
            $table->text('description')->nullable();
            $table->foreignId('member_id')->nullable()->references('id')->on('members')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->references('id')->on('branches')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->references('id')->on('birds')->nullOnDelete();
            $table->enum('type', ['hen', 'rooster', 'chick', 'broiler'])->default('hen');
            $table->enum('status', ['active', 'sold', 'donated', 'dead', 'returned', 'reassigned'])->default('active');
            $table->enum('source', ['purchased', 'donated', 'invested', 'hatched'])->default('purchased');
            $table->date('acquisition_date')->nullable();
            $table->decimal('acquisition_cost', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('bird_monthly_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bird_id')->references('id')->on('birds')->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->references('id')->on('members')->nullOnDelete();
            $table->date('image_month');
            $table->decimal('weight', 10, 2)->default(0);
            $table->string('image_path', 255);
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bird_monthly_images');
        Schema::dropIfExists('birds');
    }
};
