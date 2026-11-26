<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notification_templates')) {
            return;
        }

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('template_key', 120);
            $table->string('locale', 10)->default('ar');
            $table->string('channel', 30);
            $table->string('subject', 255)->nullable();
            $table->text('body');
            $table->jsonb('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(
                ['template_key', 'locale', 'channel'],
                'notification_templates_key_locale_channel_unique'
            );

            $table->index(['template_key', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
