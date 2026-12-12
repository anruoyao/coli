<?php

namespace App\Notifications\User;

use App\Models\Membership;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MembershipExpiredNotification extends Notification
{
    use Queueable;

    public function __construct(private Membership $membership) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(): string
    {
        return 'membership.expired';
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'message_group' => 'membership',
            'message_key' => 'expired',
            'message_params' => ['creator' => $this->membership->creator?->username],
            'metadata' => ['is_viewable' => true],
            'entity' => ['membership_id' => $this->membership->id],
            'actor' => [],
        ];
    }
}
