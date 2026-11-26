<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('member_profiles')) {
            Schema::create('member_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('full_name')->nullable();
                $table->string('nationality', 100)->nullable();
                $table->date('birth_date')->nullable();
                $table->string('city', 120)->nullable();
                $table->string('address')->nullable();
                $table->string('postal_code', 30)->nullable();
                $table->jsonb('preferences')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('member_documents')) {
            Schema::create('member_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('document_type', 80);
                $table->string('disk', 40)->default('local');
                $table->string('storage_path');
                $table->string('original_name');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('file_size');
                $table->string('sha256', 64);
                $table->string('status', 30)->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['document_type', 'status']);
            });
        }

        if (!Schema::hasTable('supplier_profiles')) {
            Schema::create('supplier_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('business_name');
                $table->string('business_type', 100)->nullable();
                $table->string('registration_number', 120)->nullable();
                $table->string('tax_number', 120)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->string('contact_email')->nullable();
                $table->string('city', 120)->nullable();
                $table->text('business_address')->nullable();
                $table->text('description')->nullable();
                $table->string('status', 30)->default('pending');
                $table->decimal('rating', 4, 2)->default(0);
                $table->unsignedInteger('rating_count')->default(0);
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();

                $table->index(['status', 'business_name']);
            });
        }

        if (!Schema::hasTable('product_categories')) {
            Schema::create('product_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')->nullable()
                    ->constrained('product_categories')->nullOnDelete();
                $table->string('name', 150);
                $table->string('slug', 180)->unique();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['parent_id', 'is_active']);
            });
        }

        if (!Schema::hasTable('collective_products')) {
            Schema::create('collective_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->nullable()
                    ->constrained('product_categories')->nullOnDelete();
                $table->foreignId('supplier_id')->constrained('supplier_profiles')->restrictOnDelete();
                $table->string('sku', 100)->unique();
                $table->string('name', 200);
                $table->string('slug', 220)->unique();
                $table->text('description')->nullable();
                $table->string('unit', 50)->default('piece');
                $table->decimal('unit_size', 12, 3)->default(1);
                $table->string('currency', 3)->default('ILS');
                $table->unsignedInteger('minimum_order_quantity')->default(1);
                $table->unsignedInteger('maximum_order_quantity')->nullable();
                $table->jsonb('specifications')->nullable();
                $table->string('status', 30)->default('draft');
                $table->timestamps();

                $table->index(['category_id', 'status']);
                $table->index(['supplier_id', 'status']);
            });
        }

        if (!Schema::hasTable('product_prices')) {
            Schema::create('product_prices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('collective_products')->cascadeOnDelete();
                $table->decimal('unit_price', 14, 4);
                $table->string('currency', 3)->default('ILS');
                $table->unsignedInteger('minimum_quantity')->default(1);
                $table->timestamp('effective_from');
                $table->timestamp('effective_until')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('change_reason', 255)->nullable();
                $table->timestamps();

                $table->index(['product_id', 'effective_from']);
            });
        }

        if (!Schema::hasTable('buying_groups')) {
            Schema::create('buying_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('collective_products')->restrictOnDelete();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->string('group_code', 80)->unique();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->decimal('unit_price', 14, 4);
                $table->string('currency', 3)->default('ILS');
                $table->unsignedInteger('minimum_quantity')->default(1);
                $table->unsignedInteger('target_quantity');
                $table->unsignedInteger('maximum_quantity')->nullable();
                $table->unsignedInteger('reserved_quantity')->default(0);
                $table->timestamp('starts_at');
                $table->timestamp('ends_at');
                $table->string('status', 30)->default('draft');
                $table->timestamp('closed_at')->nullable();
                $table->text('closure_reason')->nullable();
                $table->timestamps();

                $table->index(['status', 'ends_at']);
                $table->index(['product_id', 'status']);
            });
        }

        if (!Schema::hasTable('buying_group_members')) {
            Schema::create('buying_group_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('buying_group_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->unsignedInteger('quantity');
                $table->string('status', 30)->default('reserved');
                $table->timestamp('joined_at');
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->timestamps();

                $table->unique(['buying_group_id', 'user_id']);
                $table->index(['user_id', 'status']);
                $table->index(['buying_group_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('buying_group_members');
        Schema::dropIfExists('buying_groups');
        Schema::dropIfExists('product_prices');
        Schema::dropIfExists('collective_products');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('supplier_profiles');
        Schema::dropIfExists('member_documents');
        Schema::dropIfExists('member_profiles');
    }
};
