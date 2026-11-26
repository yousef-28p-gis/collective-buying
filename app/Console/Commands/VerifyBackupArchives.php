<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

class VerifyBackupArchives extends Command
{
    protected $signature = 'system:verify-backups';
    protected $description = 'Verify backup archive readability and checksums without restoring';

    public function handle(): int
    {
        $directory = storage_path('app/backups');

        File::ensureDirectoryExists($directory);

        $files = File::glob($directory . '/*.dump');

        $results = [];
        $failures = 0;

        foreach ($files as $file) {
            $result = [
                'file' => basename($file),
                'checked_at' => now()->toIso8601String(),
                'checksum' => 'not_checked',
                'archive_readability' => 'not_checked',
                'status' => 'failed',
            ];

            try {
                $checksumFile = $file . '.sha256';

                if (File::exists($checksumFile)) {
                    $expected = trim(explode(' ', trim(File::get($checksumFile)))[0]);
                    $actual = hash_file('sha256', $file);

                    $result['checksum'] = hash_equals($expected, $actual)
                        ? 'valid'
                        : 'invalid';
                } else {
                    $result['checksum'] = 'missing';
                }

                $process = new Process([
                    'pg_restore',
                    '--list',
                    $file,
                ]);

                $process->setTimeout(60);
                $process->run();

                $result['archive_readability'] = $process->isSuccessful()
                    ? 'readable'
                    : 'unreadable';

                $result['status'] =
                    $result['checksum'] === 'valid'
                    && $result['archive_readability'] === 'readable'
                        ? 'verified'
                        : 'failed';

                if ($result['status'] !== 'verified') {
                    $failures++;
                }
            } catch (Throwable $e) {
                $result['error'] = $e->getMessage();
                $failures++;
            }

            $results[] = $result;
        }

        $report = [
            'checked_at' => now()->toIso8601String(),
            'directory' => $directory,
            'archives_found' => count($files),
            'failures' => $failures,
            'status' => count($files) > 0 && $failures === 0
                ? 'verified'
                : 'review_required',
            'results' => $results,
            'note' => 'This command does not restore or modify any database.',
        ];

        $output = storage_path(
            'app/backup-verification/backup-' . now()->format('Ymd-His') . '.json'
        );

        File::ensureDirectoryExists(dirname($output));

        File::put(
            $output,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->table(
            ['Backup', 'Checksum', 'Archive', 'Status'],
            array_map(fn ($row) => [
                $row['file'],
                $row['checksum'],
                $row['archive_readability'],
                $row['status'],
            ], $results)
        );

        if (count($files) === 0) {
            $this->warn('No backup archives found.');
            return self::FAILURE;
        }

        $this->info("Backup verification report: {$output}");

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
