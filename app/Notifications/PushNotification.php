<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PushNotification extends Notification
{
    use Queueable;

    public $data;

    /**
     * Create a new notification instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array<string, mixed>
     */
    public function toArray($notifiable): array
    {
        return [
            'title'          => $this->data['title'] ?? 'Pemberitahuan Baru',
            'message'        => $this->data['message'] ?? '',
            'image'          => $this->data['image'] ?? null,
            'url'            => $this->data['url'] ?? null,
            'type'           => $this->data['type'] ?? 'admin_push',
            'sent_via_email' => (bool) ($this->data['sent_via_email'] ?? false),
        ];
    }
}
