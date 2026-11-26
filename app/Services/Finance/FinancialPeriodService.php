<?php

namespace App\Services\Finance;

use App\Models\FinancialPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class FinancialPeriodService
{
    public function __construct(
        private readonly FinancialAuditService $audit
    ) {
    }

    public function open(
        string $name,
        string $startsOn,
        string $endsOn,
        ?int $actorId = null
    ): FinancialPeriod {
        if (!Schema::hasTable('financial_periods')) {
            throw new RuntimeException('Financial periods table is missing.');
        }

        if ($name === '' || strlen($name) > 120) {
            throw new InvalidArgumentException('Invalid financial period name.');
        }

        if ($startsOn > $endsOn) {
            throw new InvalidArgumentException(
                'Financial period start date must precede end date.'
            );
        }

        return DB::transaction(function () use (
            $name,
            $startsOn,
            $endsOn,
            $actorId
        ) {
            // PostgreSQL transaction-level advisory lock.
            DB::select(
                "SELECT pg_advisory_xact_lock(hashtext('collective_financial_periods'))"
            );

            $overlap = FinancialPeriod::query()
                ->whereDate('starts_on', '<=', $endsOn)
                ->whereDate('ends_on', '>=', $startsOn)
                ->lockForUpdate()
                ->exists();

            if ($overlap) {
                throw new InvalidArgumentException(
                    'Financial period overlaps an existing period.'
                );
            }

            $period = FinancialPeriod::create([
                'name' => $name,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'status' => 'open',
                'opened_by' => $actorId,
            ]);

            $this->audit->record(
                event: 'financial_period.opened',
                auditableType: FinancialPeriod::class,
                auditableId: $period->id,
                newValues: [
                    'name' => $name,
                    'starts_on' => $startsOn,
                    'ends_on' => $endsOn,
                    'status' => 'open',
                ],
                actorId: $actorId,
            );

            return $period;
        }, 3);
    }

    public function assertPostingAllowed(
        ?string $postingDate = null
    ): void {
        if (!Schema::hasTable('financial_periods')) {
            // Backward compatibility during initial deployment.
            return;
        }

        $date = $postingDate ?? now()->toDateString();

        $period = FinancialPeriod::query()
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->first();

        // No configured period: do not block legacy posting.
        if (!$period) {
            return;
        }

        if ($period->status !== 'open') {
            throw new RuntimeException(
                "Posting is blocked: financial period {$period->name} is closed."
            );
        }
    }

    public function close(
        int $periodId,
        ?int $actorId = null,
        ?string $notes = null
    ): FinancialPeriod {
        return DB::transaction(function () use (
            $periodId,
            $actorId,
            $notes
        ) {
            DB::select(
                "SELECT pg_advisory_xact_lock(hashtext('collective_financial_periods'))"
            );

            $period = FinancialPeriod::query()
                ->lockForUpdate()
                ->findOrFail($periodId);

            if ($period->status === 'closed') {
                return $period;
            }

            if ($period->status !== 'open') {
                throw new RuntimeException('Invalid financial period status.');
            }

            $before = [
                'status' => $period->status,
                'closed_at' => $period->closed_at?->toISOString(),
            ];

            $period->status = 'closed';
            $period->closed_at = now();
            $period->closed_by = $actorId;
            $period->closing_notes = $notes;
            $period->save();

            $this->audit->record(
                event: 'financial_period.closed',
                auditableType: FinancialPeriod::class,
                auditableId: $period->id,
                oldValues: $before,
                newValues: [
                    'status' => 'closed',
                    'closed_at' => $period->closed_at->toISOString(),
                    'closing_notes' => $notes,
                ],
                actorId: $actorId,
            );

            return $period->refresh();
        }, 3);
    }

    public function reopen(
        int $periodId,
        int $actorId,
        string $reason
    ): FinancialPeriod {
        if (trim($reason) === '') {
            throw new InvalidArgumentException(
                'A reason is required to reopen a financial period.'
            );
        }

        return DB::transaction(function () use (
            $periodId,
            $actorId,
            $reason
        ) {
            DB::select(
                "SELECT pg_advisory_xact_lock(hashtext('collective_financial_periods'))"
            );

            $period = FinancialPeriod::query()
                ->lockForUpdate()
                ->findOrFail($periodId);

            if ($period->status !== 'closed') {
                throw new RuntimeException('Only closed periods can be reopened.');
            }

            $before = [
                'status' => $period->status,
                'closed_at' => $period->closed_at?->toISOString(),
            ];

            $period->status = 'open';
            $period->closed_at = null;
            $period->closed_by = null;
            $period->closing_notes = 'Reopened: '.$reason;
            $period->save();

            $this->audit->record(
                event: 'financial_period.reopened',
                auditableType: FinancialPeriod::class,
                auditableId: $period->id,
                oldValues: $before,
                newValues: [
                    'status' => 'open',
                    'reason' => $reason,
                ],
                actorId: $actorId,
            );

            return $period->refresh();
        }, 3);
    }

    public function current(): ?FinancialPeriod
    {
        if (!Schema::hasTable('financial_periods')) {
            return null;
        }

        $date = now()->toDateString();

        return FinancialPeriod::query()
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->first();
    }
}
