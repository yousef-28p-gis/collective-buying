<?php

namespace App\Console\Commands;

use App\Models\NotificationTemplate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class NotificationTemplateListCommand extends Command
{
    protected $signature = 'notifications:templates
                            {--key= : Filter by template key}';

    protected $description = 'List available notification templates';

    public function handle(): int
    {
        if (!Schema::hasTable('notification_templates')) {
            $this->warn('Notification templates table is missing.');
            return self::FAILURE;
        }

        $query = NotificationTemplate::query()->orderBy('template_key');

        if ($key = $this->option('key')) {
            $query->where('template_key', $key);
        }

        $rows = $query->get([
            'id',
            'template_key',
            'locale',
            'channel',
            'is_active',
            'version',
        ]);

        if ($rows->isEmpty()) {
            $this->info('No templates found.');
            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Key', 'Locale', 'Channel', 'Active', 'Version'],
            $rows->map(fn ($row) => [
                $row->id,
                $row->template_key,
                $row->locale,
                $row->channel,
                $row->is_active ? 'yes' : 'no',
                $row->version,
            ])->all()
        );

        return self::SUCCESS;
    }
}
