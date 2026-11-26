<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class CriticalSystemAlert extends Notification
{
    use Queueable;

    public function __construct(
        public string $component,
        public string $message,
        public array $details = []
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تنبيه أمني وتشغيلي حرج - منظومة الشراء الجماعي')
            ->greeting('تنبيه تشغيلي')
            ->line('تم اكتشاف مشكلة تحتاج إلى مراجعة.')
            ->line('المكون: ' . $this->component)
            ->line('التفاصيل: ' . $this->message)
            ->line('وقت الاكتشاف: ' . now()->toDateTimeString())
            ->line('رقم الخادم: ' . config('app.name'))
            ->line('يرجى مراجعة سجلات النظام وتقرير المراقبة.')
            ->line(json_encode(
                $this->details,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ));
    }
}
