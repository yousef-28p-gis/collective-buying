<?php

namespace App\Services\Notifications;

use App\Models\NotificationTemplate;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class NotificationTemplateManager
{
    private const CHANNELS = [
        'email',
        'in_app',
        'sms',
    ];

    public function create(array $data): NotificationTemplate
    {
        $this->validate($data);

        return DB::transaction(function () use ($data) {
            return NotificationTemplate::create([
                'template_key' => $data['template_key'],
                'locale' => $data['locale'],
                'channel' => $data['channel'],
                'subject' => $data['subject'] ?? null,
                'body' => $data['body'],
                'variables' => array_values($data['variables'] ?? []),
                'is_active' => $data['is_active'] ?? true,
                'version' => 1,
            ]);
        });
    }

    public function update(int $id, array $data): NotificationTemplate
    {
        $template = NotificationTemplate::query()->findOrFail($id);

        $this->validate($data);

        return DB::transaction(function () use ($template, $data) {
            $template->fill([
                'subject' => $data['subject'] ?? null,
                'body' => $data['body'],
                'variables' => array_values($data['variables'] ?? []),
                'is_active' => $data['is_active'] ?? true,
                'version' => $template->version + 1,
            ]);

            $template->save();

            return $template->refresh();
        });
    }

    public function deactivate(int $id): NotificationTemplate
    {
        $template = NotificationTemplate::query()->findOrFail($id);

        $template->is_active = false;
        $template->version++;
        $template->save();

        return $template->refresh();
    }

    private function validate(array $data): void
    {
        foreach (['template_key', 'locale', 'channel', 'body'] as $field) {
            if (!isset($data[$field]) || !is_string($data[$field])) {
                throw new InvalidArgumentException(
                    "Invalid template field: {$field}"
                );
            }
        }

        if (!in_array($data['channel'], self::CHANNELS, true)) {
            throw new InvalidArgumentException('Unsupported notification channel.');
        }

        if (!preg_match('/^[a-zA-Z0-9_.-]{2,120}$/', $data['template_key'])) {
            throw new InvalidArgumentException('Invalid template key.');
        }

        if (!preg_match('/^[a-zA-Z]{2,3}(-[a-zA-Z]{2,4})?$/', $data['locale'])) {
            throw new InvalidArgumentException('Invalid locale.');
        }

        if (mb_strlen($data['body']) > 20000) {
            throw new InvalidArgumentException('Template body is too long.');
        }

        $variables = $data['variables'] ?? [];

        if (!is_array($variables)) {
            throw new InvalidArgumentException('Variables must be an array.');
        }

        foreach ($variables as $variable) {
            if (!is_string($variable) ||
                !preg_match('/^[a-zA-Z0-9_.]+$/', $variable)) {
                throw new InvalidArgumentException('Invalid template variable.');
            }
        }
    }
}
