<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class NotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('notification_templates')) {
            return;
        }

        $templates = [
            [
                'template_key' => 'welcome',
                'locale' => 'ar',
                'channel' => 'in_app',
                'subject' => 'مرحباً بك في منظومتنا',
                'body' => 'أهلاً {{name}}، نرحب بانضمامك إلى منظومة الشراء الجماعي.',
                'variables' => ['name'],
            ],
            [
                'template_key' => 'account_activated',
                'locale' => 'ar',
                'channel' => 'in_app',
                'subject' => 'تم تفعيل حسابك',
                'body' => 'مرحباً {{name}}، أصبح حسابك فعالاً الآن.',
                'variables' => ['name'],
            ],
            [
                'template_key' => 'security_login',
                'locale' => 'ar',
                'channel' => 'email',
                'subject' => 'تنبيه تسجيل دخول',
                'body' => 'تم تسجيل الدخول إلى حسابك بتاريخ {{date}}.',
                'variables' => ['date'],
            ],
            [
                'template_key' => 'welcome',
                'locale' => 'en',
                'channel' => 'in_app',
                'subject' => 'Welcome',
                'body' => 'Hello {{name}}, welcome to our collective buying platform.',
                'variables' => ['name'],
            ],
        ];

        foreach ($templates as $template) {
            NotificationTemplate::query()->updateOrCreate(
                [
                    'template_key' => $template['template_key'],
                    'locale' => $template['locale'],
                    'channel' => $template['channel'],
                ],
                [
                    'subject' => $template['subject'],
                    'body' => $template['body'],
                    'variables' => $template['variables'],
                    'is_active' => true,
                ]
            );
        }
    }
}
