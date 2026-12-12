<?php

namespace App\Notifications\System\Compliance;

use App\Constants\Notifications;
use App\Notifications\Traits\HasSystemActor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DmcaNotification extends Notification implements ShouldQueue
{
    use HasSystemActor, Queueable;

    public function __construct(public int $requestId, public ?int $removedPostId = null)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }

        return ['database'];
    }

    public function databaseType(): string
    {
        return Notifications::DMCA;
    }

    public function toDatabase(): array
    {
        return [
            'message_group' => 'important',
            'message_key' => $this->removedPostId ? 'dmca_post_removed' : 'dmca_received',
            'message_params' => ['id' => $this->requestId, 'post' => $this->removedPostId],
            'actor' => $this->getSystemActor(),
            'entity' => ['id' => $this->requestId],
            'metadata' => ['is_viewable' => false],
        ];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notifications.important.dmca_received', ['id' => $this->requestId]))
            ->action(__('compliance.review_complaint'), route('admin.dmca.show', $this->requestId));
    }
}
