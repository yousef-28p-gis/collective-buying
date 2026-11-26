<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('collective_orders')) {
            Schema::create('collective_orders', function (Blueprint $table) {
                $table->id();

                $table->foreignId('buying_group_id')
                    ->constrained('buying_groups')
                    ->restrictOnDelete();

                $table->foreignId('buying_group_member_id')
                    ->constrained('buying_group_members')
                    ->restrictOnDelete();

                $table->foreignId('user_id')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->foreignId('product_id')
                    ->constrained('collective_products')
                    ->restrictOnDelete();

                $table->foreignId('supplier_id')
                    ->constrained('supplier_profiles')
                    ->restrictOnDelete();

                $table->string('order_number', 80)->unique();
                $table->string('idempotency_key', 120)->unique();

                $table->unsignedInteger('quantity');

                $table->decimal('unit_price', 14, 4);
                $table->decimal('subtotal', 14, 4);
                $table->decimal('total', 14, 4);

                $table->string('currency', 3)->default('ILS');

                $table->string('status', 30)->default('pending_payment');

                $table->timestamp('placed_at');
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();

                $table->jsonb('snapshot')->nullable();

                $table->timestamps();

                $table->unique(
                    ['buying_group_id', 'user_id'],
                    'collective_orders_group_user_unique'
                );

                $table->index(['user_id', 'status']);
                $table->index(['supplier_id', 'status']);
                $table->index(['buying_group_id', 'status']);
                $table->index(['status', 'placed_at']);
            });
        }

        if (!Schema::hasTable('collective_order_items')) {
            Schema::create('collective_order_items', function (Blueprint $table) {
                $table->id();

                $table->foreignId('collective_order_id')
                    ->constrained('collective_orders')
                    ->cascadeOnDelete();

                $table->foreignId('product_id')
                    ->constrained('collective_products')
                    ->restrictOnDelete();

                $table->string('product_name', 200);
                $table->string('sku', 100)->nullable();

                $table->unsignedInteger('quantity');

                $table->decimal('unit_price', 14, 4);
                $table->decimal('line_total', 14, 4);

                $table->string('currency', 3);

                $table->jsonb('product_snapshot')->nullable();

                $table->timestamps();

                $table->index(['product_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('collective_order_items');
        Schema::dropIfExists('collective_orders');
    }
};
