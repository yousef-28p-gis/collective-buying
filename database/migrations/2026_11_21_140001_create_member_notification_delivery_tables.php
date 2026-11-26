<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('member_notification_deliveries')) {
            Schema::create('member_notification_deliveries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('category', 50);
                $table->string('channel', 20);
                $table->string('idempotency_key', 100)->unique();
                $table->string('status', 20)->default('pending')->index();
                $table->jsonb('payload');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('available_at')->nullable()->index();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('failed_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();

                $table->index(['status', 'available_at']);
                $table->index(['user_id', 'category']);
            });
        }

        if (!Schema::hasTable('member_in_app_notifications')) {
            Schema::create('member_in_app_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('category', 50);
                $table->string('title', 180);
                $table->text('body');
                $table->jsonb('data')->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();
                $table->index(['user_id', 'read_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('member_in_app_notifications');
        Schema::dropIfExists('member_notification_deliveries');
    }
};
