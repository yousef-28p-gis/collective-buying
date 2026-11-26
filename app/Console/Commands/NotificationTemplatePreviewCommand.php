<?php

namespace App\Console\Commands;

use App\Services\Notifications\NotificationTemplateRenderer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

class NotificationTemplatePreviewCommand extends Command
{
    protected $signature = 'notifications:template-preview
        {key}
        {--locale=ar}
        {--channel=in_app}';

    protected $description = 'Preview a notification template';

    public function handle(NotificationTemplateRenderer $renderer): int
    {
        if (!Schema::hasTable('notification_templates')) {
            $this->error('Notification templates table is missing.');
            return self::FAILURE;
        }

        try {
            $result = $renderer->render(
                $this->argument('key'),
                [],
                $this->option('locale'),
                $this->option('channel')
            );

            $this->line('SUBJECT: ' . $result['subject']);
            $this->newLine();
            $this->line('BODY:');
            $this->line($result['body']);

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
