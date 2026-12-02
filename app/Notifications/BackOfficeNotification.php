<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Notification affichée dans la cloche du back-office (enregistrée en base). */
class BackOfficeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $kind,
        public string $title,
        public ?string $body = null,
        public ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
