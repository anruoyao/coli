<?php

namespace App\Notifications\System\Moderation;

use App\Constants\Notifications;
use App\Notifications\Traits\BaseNotification;
use App\Notifications\Traits\HasSystemActor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PostPublicationRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable, HasSystemActor, BaseNotification;

    public array $actorData;

    public $notificationType = Notifications::POST_PUBLICATION_REJECTED;

    public function __construct(
        private readonly int $postId,
        private readonly string $postHashId,
    ) {
        $this->actorData = $this->getSystemActor();
    }

    public function via(object $notifiable): array
    {
        return $this->getImportantNotificationChannels();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(__('notifications.subjects.post_publication_rejected', locale: $notifiable->language))
            ->view($this->notificationViewPath, [
                'notifiable' => $notifiable,
                'data' => $this->getData(),
                'notificationType' => $this->notificationType,
                'destinationLink' => $this->getDestinationLink(),
                'locale' => $notifiable->language,
            ]);
    }

    public function toDatabase(): array
    {
        return $this->getData();
    }

    private function getData(): array
    {
        return [
            'message_group' => 'important',
            'message_key' => 'post_publication_rejected',
            'message_params' => [],
            'metadata' => ['is_viewable' => true],
            'entity' => ['id' => $this->postId, 'hash_id' => $this->postHashId],
            'actor' => $this->actorData,
        ];
    }

    private function getDestinationLink(): string
    {
        return url('/creator');
    }
}
