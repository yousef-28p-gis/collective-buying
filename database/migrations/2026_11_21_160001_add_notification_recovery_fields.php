<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('member_notification_deliveries')) {
            Schema::table('member_notification_deliveries', function (Blueprint $table) {
                if (!Schema::hasColumn(
                    'member_notification_deliveries',
                    'processing_started_at'
                )) {
                    $table->timestamp('processing_started_at')
                        ->nullable()
                        ->index();
                }
            });
        }

        if (Schema::hasTable('member_in_app_notifications')) {
            Schema::table('member_in_app_notifications', function (Blueprint $table) {
                if (!Schema::hasColumn(
                    'member_in_app_notifications',
                    'delivery_id'
                )) {
                    $table->unsignedBigInteger('delivery_id')
                        ->nullable()
                        ->unique();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('member_in_app_notifications')
            && Schema::hasColumn('member_in_app_notifications', 'delivery_id')) {
            Schema::table('member_in_app_notifications', function (Blueprint $table) {
                $table->dropUnique(['delivery_id']);
                $table->dropColumn('delivery_id');
            });
        }

        if (Schema::hasTable('member_notification_deliveries')
            && Schema::hasColumn('member_notification_deliveries', 'processing_started_at')) {
            Schema::table('member_notification_deliveries', function (Blueprint $table) {
                $table->dropIndex(['processing_started_at']);
                $table->dropColumn('processing_started_at');
            });
        }
    }
};
