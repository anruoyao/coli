<?php

namespace App\Notifications\User\Commissions;

use App\Models\CommissionOrder;
use App\Models\CommissionRequest;
use App\Models\User;
use Illuminate\Notifications\Notification;

class CommissionNotification extends Notification
{
    public function __construct(
        private string $event,
        private CommissionRequest $request,
        private User $actor,
        private ?CommissionOrder $order = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(): string
    {
        return 'commission.'.$this->event;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'message_group' => 'commissions',
            'message_key' => $this->event,
            'message_params' => ['title' => $this->request->title],
            'actor' => [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
                'avatar_url' => $this->actor->avatar_url,
                'username' => $this->actor->username,
                'type' => 'user',
                'verified' => $this->actor->isVerified(),
            ],
            'entity' => [
                'id' => $this->order?->id ?? $this->request->id,
                'uuid' => $this->order?->uuid ?? $this->request->uuid,
                'title' => $this->request->title,
            ],
            'metadata' => [
                'is_viewable' => true,
                'destination_url' => url($this->order ? '/commissions/dashboard' : '/commissions/'.$this->request->uuid),
            ],
        ];
    }
}
