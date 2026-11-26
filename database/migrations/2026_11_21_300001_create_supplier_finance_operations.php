<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier_profiles');
            $table->foreignId('supplier_payable_id')
                ->nullable()
                ->constrained('supplier_payables');

            $table->string('invoice_number', 100);
            $table->string('idempotency_key', 150)->unique();

            $table->decimal('gross_amount', 18, 4);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('net_amount', 18, 4);
            $table->decimal('paid_amount', 18, 4)->default(0);

            $table->char('currency', 3)->default('ILS');
            $table->string('status', 30)->default('submitted');

            $table->date('invoice_date');
            $table->date('due_date')->nullable();

            $table->text('description')->nullable();
            $table->jsonb('metadata')->nullable();

            $table->foreignId('submitted_by')->nullable()->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->unique(['supplier_id', 'invoice_number']);
            $table->index(['supplier_id', 'status']);
            $table->index(['due_date', 'status']);
        });

        Schema::create('supplier_invoice_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_invoice_id')
                ->constrained('supplier_invoices');

            $table->foreignId('supplier_payable_id')
                ->nullable()
                ->constrained('supplier_payables');

            $table->string('reference', 150)->unique();
            $table->string('idempotency_key', 150)->unique();

            $table->decimal('amount', 18, 4);
            $table->char('currency', 3);

            $table->string('payment_method', 50)->nullable();
            $table->string('external_reference', 150)->nullable();

            $table->string('status', 30)->default('pending');

            $table->foreignId('processed_by')->nullable()->constrained('users');
            $table->timestamp('processed_at')->nullable();

            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index(['supplier_invoice_id', 'status']);
        });

        Schema::create('supplier_fee_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('supplier_profiles');

            $table->string('fee_code', 100);
            $table->string('name', 180);
            $table->text('description')->nullable();

            $table->string('calculation_type', 20);
            $table->decimal('amount', 18, 4);
            $table->char('currency', 3)->default('ILS');

            $table->date('effective_from');
            $table->date('effective_until')->nullable();

            $table->string('status', 20)->default('draft');
            $table->timestamp('announced_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->jsonb('metadata')->nullable();

            $table->timestamps();

            $table->index(['supplier_id', 'status']);
            $table->index(['effective_from', 'effective_until']);
        });

        Schema::create('supplier_statement_exports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_id')
                ->constrained('supplier_profiles');

            $table->string('statement_number', 100)->unique();
            $table->date('period_from');
            $table->date('period_until');

            $table->char('currency', 3);
            $table->decimal('opening_balance', 18, 4)->default(0);
            $table->decimal('total_payables', 18, 4)->default(0);
            $table->decimal('total_commissions', 18, 4)->default(0);
            $table->decimal('total_paid', 18, 4)->default(0);
            $table->decimal('closing_balance', 18, 4)->default(0);

            $table->string('status', 20)->default('generated');
            $table->foreignId('generated_by')->nullable()->constrained('users');

            $table->jsonb('snapshot');
            $table->timestamps();

            $table->index(['supplier_id', 'period_from', 'period_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_statement_exports');
        Schema::dropIfExists('supplier_fee_schedules');
        Schema::dropIfExists('supplier_invoice_payments');
        Schema::dropIfExists('supplier_invoices');
    }
};
