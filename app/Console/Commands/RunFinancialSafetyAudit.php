<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Finance\FinancialIntegrityService;
use Illuminate\Support\Facades\File;
use Throwable;

class RunFinancialSafetyAudit extends Command
{
    protected $signature = 'system:financial-safety-audit';

    protected $description = 'Run read-only financial integrity inspection';

    public function handle(FinancialIntegrityService $service): int
    {
        try {
            $result = $service->inspect();

            if (!is_array($result)) {
                throw new \RuntimeException(
                    'Financial integrity service returned an invalid result.'
                );
            }

            $report = [
                'created_at' => now()->toIso8601String(),
                'status' => 'review_required',
                'result' => $result,
                'read_only' => true,
            ];

            $path = storage_path(
                'app/final-audit/financial-safety-' .
                now()->format('Ymd-His') . '.json'
            );

            File::ensureDirectoryExists(dirname($path));

            File::put(
                $path,
                json_encode(
                    $report,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                )
            );

            $this->info('Financial inspection completed.');
            $this->info("Report: {$path}");

            $this->line(
                'The report requires human review; this command does not approve financial safety.'
            );

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);

            $this->error(
                'Financial safety audit failed: ' . $e->getMessage()
            );

            return self::FAILURE;
        }
    }
}
