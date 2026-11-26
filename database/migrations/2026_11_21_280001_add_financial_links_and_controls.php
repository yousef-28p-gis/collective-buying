<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('payment_transactions') &&
            !Schema::hasColumn('payment_transactions', 'journal_entry_id')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->foreignId('journal_entry_id')
                    ->nullable()
                    ->constrained('journal_entries')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasTable('wallets') &&
            !Schema::hasColumn('wallets', 'daily_withdrawal_limit')) {
            Schema::table('wallets', function (Blueprint $table) {
                $table->decimal('daily_withdrawal_limit', 18, 4)->nullable();
                $table->decimal('single_transaction_limit', 18, 4)->nullable();
                $table->timestamp('last_activity_at')->nullable();
            });
        }

        if (Schema::hasTable('wallet_transactions') &&
            !Schema::hasColumn('wallet_transactions', 'reviewed_by')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                $table->foreignId('reviewed_by')->nullable()
                    ->constrained('users')->nullOnDelete();
            });
        }

        Schema::create('financial_withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('idempotency_key', 150)->unique();
            $table->decimal('amount', 18, 4);
            $table->string('currency', 3);
            $table->string('destination_type', 30);
            $table->string('destination_reference', 190);
            $table->string('status', 20)->default('pending');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->timestamp('requested_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['wallet_id', 'status']);
            $table->index(['status', 'requested_at']);
        });

        Schema::create('financial_limits', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 30);
            $table->string('scope_key', 100)->default('*');
            $table->string('limit_type', 40);
            $table->decimal('limit_amount', 18, 4);
            $table->string('currency', 3)->default('ILS');
            $table->boolean('is_active')->default(true);
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->unique(['scope', 'scope_key', 'limit_type', 'currency'], 'financial_limits_unique');
        });

        Schema::create('financial_daily_counters', function (Blueprint $table) {
            $table->id();
            $table->string('counter_key', 190);
            $table->date('counter_date');
            $table->decimal('total_amount', 18, 4)->default(0);
            $table->unsignedInteger('operation_count')->default(0);
            $table->timestamps();

            $table->unique(['counter_key', 'counter_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_daily_counters');
        Schema::dropIfExists('financial_limits');
        Schema::dropIfExists('financial_withdrawal_requests');

        if (Schema::hasTable('wallet_transactions') &&
            Schema::hasColumn('wallet_transactions', 'reviewed_by')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('reviewed_by');
            });
        }

        if (Schema::hasTable('wallets')) {
            Schema::table('wallets', function (Blueprint $table) {
                if (Schema::hasColumn('wallets', 'daily_withdrawal_limit')) {
                    $table->dropColumn([
                        'daily_withdrawal_limit',
                        'single_transaction_limit',
                        'last_activity_at',
                    ]);
                }
            });
        }

        if (Schema::hasTable('payment_transactions') &&
            Schema::hasColumn('payment_transactions', 'journal_entry_id')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('journal_entry_id');
            });
        }
    }
};
