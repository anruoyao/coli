<?php

namespace App\Notifications\User;

use App\Models\PostReward;
use App\Notifications\Traits\BaseNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PostRewardReceivedNotification extends Notification
{
    use Queueable;

    use BaseNotification;

    public string $notificationType = 'important.post_reward';

    public function __construct(private readonly PostReward $reward) {}

    public function via(object $notifiable): array
    {
        $channels = [];
        if ($this->reward->notify_in_app) $channels[] = 'database';
        if ($this->reward->notify_email && filled($notifiable->email) && $this->isEmailEnabled()) $channels[] = 'mail';
        return $channels;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'message_group' => 'important',
            'message_key' => 'post_reward',
            'message_params' => [
                'post_title' => (string) ($this->reward->post?->title ?: '作品'),
                'amount' => number_format($this->reward->amount_minor / 100, 2),
            ],
            'metadata' => ['is_viewable' => true, 'post_reward_id' => $this->reward->id, 'currency' => 'CNY'],
            'entity' => ['id' => $this->reward->post_id, 'url' => $this->reward->post?->url],
            'actor' => ['id' => 0, 'name' => config('app.name'), 'avatar_url' => null, 'username' => 'system', 'type' => 'system', 'verified' => true],
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toDatabase($notifiable);
        $locale = $notifiable->language ?: config('app.locale');
        return (new MailMessage())->subject(__('notifications.subjects.post_reward', locale: $locale))
            ->view($this->notificationViewPath, [
                'notifiable' => $notifiable,
                'data' => $data,
                'notificationType' => $this->notificationType,
                'destinationLink' => $this->reward->post?->url ?? url('/wallet'),
                'locale' => $locale,
            ]);
    }
}
