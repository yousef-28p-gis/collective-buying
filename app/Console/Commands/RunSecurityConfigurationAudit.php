<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RunSecurityConfigurationAudit extends Command
{
    protected $signature = 'system:security-audit';

    protected $description = 'Inspect Laravel security configuration without modifying data';

    public function handle(): int
    {
        $checks = [];

        $add = function (string $name, bool $passed, string $details) use (&$checks) {
            $checks[] = [
                'check' => $name,
                'status' => $passed ? 'PASS' : 'REVIEW',
                'details' => $details,
            ];
        };

        $add(
            'APP_DEBUG',
            config('app.debug') === false,
            config('app.debug') ? 'Debug is enabled' : 'Debug is disabled'
        );

        $add(
            'APP_KEY',
            filled(config('app.key')),
            filled(config('app.key')) ? 'Application key is configured' : 'Application key missing'
        );

        $add(
            'HTTPS_APP_URL',
            str_starts_with((string) config('app.url'), 'https://'),
            (string) config('app.url')
        );

        $add(
            'SESSION_HTTP_ONLY',
            config('session.http_only') === true,
            'Session HTTP-only configuration'
        );

        $add(
            'SESSION_SECURE_COOKIE',
            config('session.secure') === true,
            'Secure session cookie configuration'
        );

        $add(
            'SESSION_SAME_SITE',
            in_array(config('session.same_site'), ['lax', 'strict'], true),
            'SameSite=' . (string) config('session.same_site')
        );

        $add(
            'CSRF_MIDDLEWARE',
            class_exists(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
                || class_exists(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class),
            'Laravel CSRF middleware availability'
        );

        $middlewareFile = base_path('bootstrap/app.php');
        $middlewareContent = File::exists($middlewareFile)
            ? File::get($middlewareFile)
            : '';

        $add(
            'SECURITY_HEADERS_MIDDLEWARE',
            str_contains($middlewareContent, 'SecurityHeaders::class'),
            'SecurityHeaders registration'
        );

        $add(
            'PASSWORD_HASHING',
            config('hashing.driver') === 'bcrypt'
                || config('hashing.driver') === 'argon'
                || config('hashing.driver') === 'argon2id',
            'Configured password hashing driver'
        );

        $failed = count(array_filter(
            $checks,
            fn ($check) => $check['status'] !== 'PASS'
        ));

        $report = [
            'created_at' => now()->toIso8601String(),
            'status' => $failed === 0 ? 'passed' : 'review_required',
            'total_checks' => count($checks),
            'failed_checks' => $failed,
            'checks' => $checks,
            'note' => 'Configuration inspection only; this is not a penetration test.',
        ];

        $directory = storage_path('app/security-audits');

        File::ensureDirectoryExists($directory);

        $path = $directory . '/security-' . now()->format('Ymd-His') . '.json';

        File::put(
            $path,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->table(
            ['Check', 'Status', 'Details'],
            array_map(
                fn ($row) => [
                    $row['check'],
                    $row['status'],
                    $row['details'],
                ],
                $checks
            )
        );

        $this->info("Security report: {$path}");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
