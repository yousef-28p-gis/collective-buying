<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('financial_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open');
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->text('closing_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'starts_on', 'ends_on']);
            $table->unique(['starts_on', 'ends_on']);
        });

        Schema::create('supplier_payables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier_profiles')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('idempotency_key', 150)->unique();
            $table->string('currency', 3)->default('ILS');
            $table->decimal('gross_amount', 18, 4);
            $table->decimal('paid_amount', 18, 4)->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->date('due_date')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['supplier_id', 'status']);
            $table->index('due_date');
        });

        Schema::create('supplier_payable_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_payable_id')->constrained('supplier_payables')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->restrictOnDelete();
            $table->string('idempotency_key', 150)->unique();
            $table->decimal('amount', 18, 4);
            $table->string('currency', 3);
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->nullable()->constrained('supplier_profiles')->nullOnDelete();
            $table->unsignedBigInteger('collective_order_id')->nullable()->index();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('idempotency_key', 150)->unique();
            $table->decimal('base_amount', 18, 4);
            $table->decimal('rate', 8, 4);
            $table->decimal('commission_amount', 18, 4);
            $table->string('currency', 3)->default('ILS');
            $table->string('status', 20)->default('accrued');
            $table->timestamp('recognized_at');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['supplier_id', 'status']);
        });

        Schema::create('financial_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_transaction_id')->constrained('payment_transactions')->restrictOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('idempotency_key', 150)->unique();
            $table->decimal('amount', 18, 4);
            $table->string('currency', 3);
            $table->string('status', 20)->default('pending');
            $table->text('reason');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at');
            $table->timestamp('approved_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['payment_transaction_id', 'status']);
        });

        Schema::create('financial_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->string('source', 50);
            $table->string('external_reference', 150);
            $table->string('internal_reference', 150)->nullable();
            $table->decimal('amount', 18, 4);
            $table->string('currency', 3);
            $table->string('status', 20)->default('unmatched');
            $table->jsonb('metadata')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'external_reference']);
            $table->index(['status', 'source']);
        });

        Schema::create('financial_operation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('operation', 60);
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id');
            $table->string('idempotency_key', 150)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('details')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
            $table->index(['operation', 'created_at']);
        });

        // لا نضيف FK إلى collective_orders قبل إنشاء جدول الطلبات.
        // العمود في commissions يبقى قابلاً للربط عند اكتمال محرك الطلبات.
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_operation_logs');
        Schema::dropIfExists('financial_reconciliations');
        Schema::dropIfExists('financial_refunds');
        Schema::dropIfExists('platform_commissions');
        Schema::dropIfExists('supplier_payable_payments');
        Schema::dropIfExists('supplier_payables');
        Schema::dropIfExists('financial_periods');
    }
};
