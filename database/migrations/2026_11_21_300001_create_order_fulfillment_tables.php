<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('supplier_purchase_orders')) {
            Schema::create('supplier_purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_id')->constrained('supplier_profiles')->restrictOnDelete();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('purchase_order_number')->unique();
                $table->string('idempotency_key')->unique();
                $table->string('currency', 3)->default('ILS');
                $table->decimal('subtotal', 18, 4)->default(0);
                $table->string('status', 40)->default('draft');
                $table->timestamp('issued_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->text('notes')->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();
                $table->index(['supplier_id', 'status']);
            });
        }

        if (!Schema::hasTable('supplier_purchase_order_items')) {
            Schema::create('supplier_purchase_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_order_id')->constrained('supplier_purchase_orders')->cascadeOnDelete();
                $table->foreignId('collective_order_id')->constrained('collective_orders')->restrictOnDelete();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->integer('quantity');
                $table->integer('confirmed_quantity')->nullable();
                $table->decimal('unit_price', 18, 4);
                $table->decimal('line_total', 18, 4);
                $table->string('status', 40)->default('pending');
                $table->text('supplier_notes')->nullable();
                $table->timestamps();
                $table->unique(['purchase_order_id', 'collective_order_id']);
            });
        }

        if (!Schema::hasTable('collective_order_events')) {
            Schema::create('collective_order_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('collective_order_id')->constrained('collective_orders')->cascadeOnDelete();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('event', 100);
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40)->nullable();
                $table->text('description')->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['collective_order_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('order_shipments')) {
            Schema::create('order_shipments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_order_id')->constrained('supplier_purchase_orders')->restrictOnDelete();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('carrier')->nullable();
                $table->string('tracking_number')->nullable();
                $table->string('status', 40)->default('preparing');
                $table->timestamp('shipped_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->text('notes')->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();
                $table->index(['purchase_order_id', 'status']);
            });
        }

        if (!Schema::hasTable('order_shipment_items')) {
            Schema::create('order_shipment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained('order_shipments')->cascadeOnDelete();
                $table->foreignId('purchase_order_item_id')->constrained('supplier_purchase_order_items')->restrictOnDelete();
                $table->integer('quantity');
                $table->timestamps();
                $table->unique(['shipment_id', 'purchase_order_item_id']);
            });
        }

        if (!Schema::hasTable('order_delivery_confirmations')) {
            Schema::create('order_delivery_confirmations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('collective_order_id')->constrained('collective_orders')->restrictOnDelete();
                $table->unsignedBigInteger('confirmed_by');
                $table->string('status', 40);
                $table->integer('received_quantity')->default(0);
                $table->text('notes')->nullable();
                $table->timestamp('confirmed_at');
                $table->timestamps();
                $table->index(['collective_order_id', 'status']);
            });
        }

        if (!Schema::hasTable('order_return_requests')) {
            Schema::create('order_return_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('collective_order_id')->constrained('collective_orders')->restrictOnDelete();
                $table->unsignedBigInteger('user_id');
                $table->string('reason', 100);
                $table->text('description')->nullable();
                $table->string('status', 40)->default('pending');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamp('requested_at');
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status']);
                $table->index(['collective_order_id', 'status']);
            });
        }

        if (!Schema::hasTable('order_return_items')) {
            Schema::create('order_return_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('return_request_id')->constrained('order_return_requests')->cascadeOnDelete();
                $table->unsignedBigInteger('collective_order_item_id');
                $table->integer('quantity');
                $table->string('condition', 40)->nullable();
                $table->string('resolution', 40)->nullable();
                $table->timestamps();
                $table->unique(['return_request_id', 'collective_order_item_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_return_requests');
        Schema::dropIfExists('order_delivery_confirmations');
        Schema::dropIfExists('order_shipment_items');
        Schema::dropIfExists('order_shipments');
        Schema::dropIfExists('collective_order_events');
        Schema::dropIfExists('supplier_purchase_order_items');
        Schema::dropIfExists('supplier_purchase_orders');
    }
};
