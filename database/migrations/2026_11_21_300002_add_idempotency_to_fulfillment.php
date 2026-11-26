<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (
            Schema::hasTable('order_shipments') &&
            !Schema::hasColumn('order_shipments', 'idempotency_key')
        ) {
            Schema::table('order_shipments', function (Blueprint $table) {
                $table->string('idempotency_key', 150)->nullable()->unique();
            });
        }

        if (
            Schema::hasTable('order_delivery_confirmations') &&
            !Schema::hasColumn('order_delivery_confirmations', 'idempotency_key')
        ) {
            Schema::table('order_delivery_confirmations', function (Blueprint $table) {
                $table->string('idempotency_key', 150)->nullable()->unique();
            });
        }

        if (
            Schema::hasTable('order_return_requests') &&
            !Schema::hasColumn('order_return_requests', 'idempotency_key')
        ) {
            Schema::table('order_return_requests', function (Blueprint $table) {
                $table->string('idempotency_key', 150)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('order_return_requests') &&
            Schema::hasColumn('order_return_requests', 'idempotency_key')
        ) {
            Schema::table('order_return_requests', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        if (
            Schema::hasTable('order_delivery_confirmations') &&
            Schema::hasColumn('order_delivery_confirmations', 'idempotency_key')
        ) {
            Schema::table('order_delivery_confirmations', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        if (
            Schema::hasTable('order_shipments') &&
            Schema::hasColumn('order_shipments', 'idempotency_key')
        ) {
            Schema::table('order_shipments', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }
    }
};
