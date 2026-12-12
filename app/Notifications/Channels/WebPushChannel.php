<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;

class WebPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        // Delivery is dispatched after the database channel persists the localized notification data.
    }
}
