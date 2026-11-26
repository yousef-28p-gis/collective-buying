<?php

namespace Tests\Feature\Notifications;

use App\Models\NotificationTemplate;
use App\Services\Notifications\NotificationTemplateManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class NotificationTemplateManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_template(): void
    {
        $template = app(NotificationTemplateManager::class)->create([
            'template_key' => 'order_update',
            'locale' => 'ar',
            'channel' => 'in_app',
            'subject' => 'تحديث',
            'body' => 'تم تحديث طلبك {{order_number}}',
            'variables' => ['order_number'],
        ]);

        $this->assertDatabaseHas('notification_templates', [
            'id' => $template->id,
            'template_key' => 'order_update',
        ]);
    }

    public function test_it_rejects_unsupported_channels(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(NotificationTemplateManager::class)->create([
            'template_key' => 'invalid_test',
            'locale' => 'ar',
            'channel' => 'telegram',
            'body' => 'Test',
            'variables' => [],
        ]);
    }

    public function test_it_increments_template_version_on_update(): void
    {
        $template = NotificationTemplate::create([
            'template_key' => 'version_test',
            'locale' => 'ar',
            'channel' => 'in_app',
            'body' => 'Old',
            'variables' => [],
            'is_active' => true,
            'version' => 1,
        ]);

        $updated = app(NotificationTemplateManager::class)->update(
            $template->id,
            [
                'template_key' => 'version_test',
                'locale' => 'ar',
                'channel' => 'in_app',
                'body' => 'New',
                'variables' => [],
            ]
        );

        $this->assertSame(2, $updated->version);
        $this->assertSame('New', $updated->body);
    }

    public function test_it_can_deactivate_a_template(): void
    {
        $template = NotificationTemplate::create([
            'template_key' => 'deactivate_test',
            'locale' => 'ar',
            'channel' => 'in_app',
            'body' => 'Test',
            'variables' => [],
            'is_active' => true,
            'version' => 1,
        ]);

        $result = app(NotificationTemplateManager::class)
            ->deactivate($template->id);

        $this->assertFalse($result->is_active);
        $this->assertSame(2, $result->version);
    }
}
