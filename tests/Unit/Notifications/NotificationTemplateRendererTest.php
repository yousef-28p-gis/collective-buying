<?php

namespace Tests\Unit\Notifications;

use App\Models\NotificationTemplate;
use App\Services\Notifications\NotificationTemplateRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTemplateRendererTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_renders_allowed_variables(): void
    {
        NotificationTemplate::create([
            'template_key' => 'test_message',
            'locale' => 'ar',
            'channel' => 'in_app',
            'subject' => 'Hello {{name}}',
            'body' => 'Welcome {{name}}',
            'variables' => ['name'],
            'is_active' => true,
            'version' => 1,
        ]);

        $result = app(NotificationTemplateRenderer::class)->render(
            'test_message',
            ['name' => 'Ali'],
            'ar',
            'in_app'
        );

        $this->assertSame('Hello Ali', $result['subject']);
        $this->assertSame('Welcome Ali', $result['body']);
    }

    public function test_it_escapes_html_in_variable_values(): void
    {
        NotificationTemplate::create([
            'template_key' => 'escape_test',
            'locale' => 'ar',
            'channel' => 'in_app',
            'body' => 'Hello {{name}}',
            'variables' => ['name'],
            'is_active' => true,
            'version' => 1,
        ]);

        $result = app(NotificationTemplateRenderer::class)->render(
            'escape_test',
            ['name' => '<script>alert(1)</script>']
        );

        $this->assertStringNotContainsString('<script>', $result['body']);
        $this->assertStringContainsString('&lt;script&gt;', $result['body']);
    }

    public function test_it_uses_arabic_fallback_when_translation_is_missing(): void
    {
        NotificationTemplate::create([
            'template_key' => 'fallback_test',
            'locale' => 'ar',
            'channel' => 'in_app',
            'body' => 'مرحباً {{name}}',
            'variables' => ['name'],
            'is_active' => true,
            'version' => 1,
        ]);

        $result = app(NotificationTemplateRenderer::class)->render(
            'fallback_test',
            ['name' => 'Ali'],
            'en'
        );

        $this->assertSame('ar', $result['locale']);
        $this->assertSame('مرحباً Ali', $result['body']);
    }
}
