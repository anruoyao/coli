<?php

namespace App\Notifications\User\Events;

use App\Notifications\Traits\BaseNotification;
use Illuminate\Notifications\Notification;

class ContestEntryNotification extends Notification
{
    use BaseNotification;

    public $notificationType = 'contest_entry';

    public function __construct(
        private string $outcome,
        private string $contestTitle,
        private string $slug,
        private string $entryTitle,
        private ?int $rank = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'message_group' => 'events',
            'message_key' => $this->outcome,
            'message_params' => ['contest' => $this->contestTitle, 'entry' => $this->entryTitle, 'rank' => $this->rank],
            'entity' => ['title' => $this->contestTitle, 'slug' => $this->slug],
            'actor' => [
                'id' => 0, 'name' => config('app.name'), 'username' => 'system', 'type' => 'system',
                'avatar_url' => asset('assets/logos/light.png'), 'verified' => true,
            ],
            'metadata' => ['is_viewable' => true, 'destination_url' => '/contests/'.$this->slug],
        ];
    }
}
