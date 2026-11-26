<?php

namespace App\Services\Notifications;

use App\Models\NotificationTemplate;
use InvalidArgumentException;

class NotificationTemplateRenderer
{
    public function render(
        string $key,
        array $data = [],
        string $locale = 'ar',
        string $channel = 'in_app'
    ): array {
        $template = NotificationTemplate::query()
            ->where('template_key', $key)
            ->where('locale', $locale)
            ->where('channel', $channel)
            ->where('is_active', true)
            ->first();

        if (!$template && $locale !== 'ar') {
            $template = NotificationTemplate::query()
                ->where('template_key', $key)
                ->where('locale', 'ar')
                ->where('channel', $channel)
                ->where('is_active', true)
                ->first();
        }

        if (!$template) {
            throw new InvalidArgumentException(
                "Active notification template not found: {$key}"
            );
        }

        $allowed = $template->variables ?? [];

        if (!is_array($allowed)) {
            $allowed = [];
        }

        $values = [];

        foreach ($allowed as $variable) {
            if (!is_string($variable) || $variable === '') {
                continue;
            }

            $values[$variable] = $data[$variable] ?? '';
        }

        return [
            'template_id' => $template->id,
            'template_key' => $template->template_key,
            'locale' => $template->locale,
            'channel' => $template->channel,
            'version' => $template->version,
            'subject' => $this->replace($template->subject ?? '', $values),
            'body' => $this->replace($template->body, $values),
        ];
    }

    private function replace(string $text, array $values): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/',
            function ($matches) use ($values) {
                $key = $matches[1];

                if (!array_key_exists($key, $values)) {
                    return '';
                }

                $value = $values[$key];

                if (!is_scalar($value) && $value !== null) {
                    return '';
                }

                return htmlspecialchars(
                    (string) ($value ?? ''),
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                );
            },
            $text
        ) ?? $text;
    }
}
