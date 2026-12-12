<?php

namespace App\Jobs\Notification;

use App\Models\PushSubscription;
use App\Services\Notification\WebPushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWebPushNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $userId, public array $payload) {}

    public function handle(WebPushService $service): void
    {
        PushSubscription::where('user_id', $this->userId)->each(fn ($subscription) => $service->send($subscription, $this->payload));
    }
}
