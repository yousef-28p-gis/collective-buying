<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('order_disputes')) {
            Schema::create('order_disputes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('collective_order_id')->constrained('collective_orders')->restrictOnDelete();
                $table->unsignedBigInteger('opened_by');
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('dispute_number', 40)->unique();
                $table->string('category', 60);
                $table->string('status', 40)->default('open');
                $table->string('priority', 20)->default('normal');
                $table->text('description');
                $table->timestamp('opened_at');
                $table->timestamp('response_deadline')->nullable();
                $table->timestamp('resolution_deadline')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->unsignedBigInteger('assigned_to')->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->string('resolution', 60)->nullable();
                $table->text('resolution_notes')->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();
                $table->index(['status', 'priority']);
                $table->index(['opened_by', 'status']);
                $table->index(['supplier_id', 'status']);
                $table->index(['response_deadline', 'status']);
            });
        }

        if (!Schema::hasTable('dispute_messages')) {
            Schema::create('dispute_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dispute_id')->constrained('order_disputes')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id');
                $table->string('message_type', 30)->default('message');
                $table->text('body');
                $table->boolean('internal')->default(false);
                $table->timestamp('created_at')->useCurrent();
                $table->index(['dispute_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('dispute_evidence')) {
            Schema::create('dispute_evidence', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dispute_id')->constrained('order_disputes')->cascadeOnDelete();
                $table->unsignedBigInteger('uploaded_by');
                $table->string('disk', 40);
                $table->string('path', 500);
                $table->string('original_name', 255);
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size');
                $table->string('sha256', 64);
                $table->string('status', 30)->default('pending_scan');
                $table->timestamp('created_at')->useCurrent();
                $table->index(['dispute_id', 'status']);
                $table->index('sha256');
            });
        }

        if (!Schema::hasTable('dispute_status_history')) {
            Schema::create('dispute_status_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dispute_id')->constrained('order_disputes')->cascadeOnDelete();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40);
                $table->text('reason')->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['dispute_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_status_history');
        Schema::dropIfExists('dispute_evidence');
        Schema::dropIfExists('dispute_messages');
        Schema::dropIfExists('order_disputes');
    }
};
