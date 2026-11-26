<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ledger_accounts')) {
            Schema::create('ledger_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('account_code', 100)->unique();
                $table->string('name', 200);
                $table->string('account_type', 30);
                $table->string('normal_balance', 10);
                $table->string('currency', 3)->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->foreignId('parent_id')
                    ->nullable()
                    ->constrained('ledger_accounts')
                    ->restrictOnDelete();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();
                $table->index(['account_type', 'is_active']);
                $table->index(['currency', 'is_active']);
            });
        }

        if (!Schema::hasTable('journal_entries')) {
            Schema::create('journal_entries', function (Blueprint $table) {
                $table->id();
                $table->string('entry_number', 100)->unique();
                $table->string('idempotency_key', 150)->unique();
                $table->string('description', 500);
                $table->string('currency', 3);
                $table->string('status', 20)->default('posted');
                $table->timestamp('posted_at');
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->foreignId('reversal_of_id')
                    ->nullable()
                    ->constrained('journal_entries')
                    ->restrictOnDelete();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();
                $table->index(['status', 'posted_at']);
                $table->index(['currency', 'posted_at']);
            });
        }

        if (!Schema::hasTable('journal_entry_lines')) {
            Schema::create('journal_entry_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('journal_entry_id')
                    ->constrained('journal_entries')
                    ->restrictOnDelete();
                $table->foreignId('ledger_account_id')
                    ->constrained('ledger_accounts')
                    ->restrictOnDelete();
                $table->decimal('debit', 20, 4)->default(0);
                $table->decimal('credit', 20, 4)->default(0);
                $table->string('currency', 3);
                $table->string('description', 500)->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();
                $table->index(['ledger_account_id', 'created_at']);
                $table->index(['journal_entry_id', 'ledger_account_id']);
            });
        }

        if (!Schema::hasTable('wallets')) {
            Schema::create('wallets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->restrictOnDelete();
                $table->string('currency', 3);
                $table->foreignId('available_account_id')
                    ->constrained('ledger_accounts')
                    ->restrictOnDelete();
                $table->foreignId('reserved_account_id')
                    ->constrained('ledger_accounts')
                    ->restrictOnDelete();
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->unique(['user_id', 'currency']);
                $table->index(['status', 'currency']);
            });
        }

        if (!Schema::hasTable('wallet_transactions')) {
            Schema::create('wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('wallet_id')
                    ->constrained('wallets')
                    ->restrictOnDelete();
                $table->foreignId('journal_entry_id')
                    ->constrained('journal_entries')
                    ->restrictOnDelete();
                $table->string('idempotency_key', 150)->unique();
                $table->string('transaction_type', 30);
                $table->decimal('amount', 20, 4);
                $table->string('currency', 3);
                $table->string('status', 20)->default('completed');
                $table->string('reference_type', 100)->nullable();
                $table->string('reference_id', 100)->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();
                $table->index(['wallet_id', 'created_at']);
                $table->index(['transaction_type', 'created_at']);
                $table->index(['reference_type', 'reference_id']);
            });
        }

        if (!Schema::hasTable('payment_transactions')) {
            Schema::create('payment_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->restrictOnDelete();
                $table->foreignId('wallet_id')
                    ->nullable()
                    ->constrained('wallets')
                    ->restrictOnDelete();
                $table->foreignId('collective_order_id')
                    ->nullable()
                    ->constrained('collective_orders')
                    ->restrictOnDelete();
                $table->string('payment_number', 100)->unique();
                $table->string('idempotency_key', 150)->unique();
                $table->string('payment_method', 30);
                $table->string('provider', 100)->nullable();
                $table->string('provider_reference', 200)->nullable();
                $table->decimal('amount', 20, 4);
                $table->string('currency', 3);
                $table->string('status', 30)->default('pending');
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->foreignId('reviewed_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->text('review_notes')->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status']);
                $table->index(['status', 'created_at']);
                $table->index(['provider', 'provider_reference']);
            });
        }

        // Database-level monetary constraints.
        DB::statement("
            ALTER TABLE journal_entry_lines
            ADD CONSTRAINT journal_lines_nonnegative
            CHECK (debit >= 0 AND credit >= 0)
        ");

        DB::statement("
            ALTER TABLE journal_entry_lines
            ADD CONSTRAINT journal_lines_one_side_only
            CHECK (
                (debit > 0 AND credit = 0)
                OR
                (credit > 0 AND debit = 0)
            )
        ");

        DB::statement("
            ALTER TABLE wallet_transactions
            ADD CONSTRAINT wallet_transactions_positive_amount
            CHECK (amount > 0)
        ");

        DB::statement("
            ALTER TABLE payment_transactions
            ADD CONSTRAINT payment_transactions_positive_amount
            CHECK (amount > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('ledger_accounts');
    }
};
