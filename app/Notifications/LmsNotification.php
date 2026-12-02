<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Generic in-app notification. Title/body are stored as translation keys + params
 * so they render in the reader's locale.
 */
class LmsNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public array $params = [],
        public ?string $url = null,
        public string $icon = 'ri-notification-3-line',
        public ?string $body = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'params' => $this->params,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
        ];
    }
}
