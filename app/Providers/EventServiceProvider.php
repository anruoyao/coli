<?php

namespace App\Providers;

use App\Jobs\Notification\SendWebPushNotification;
use App\Models\User;
use App\Notifications\Channels\DeduplicatedDatabaseChannel;
use App\Notifications\User\Chat\MessageReceivedNotification;
use App\Services\Notification\NotificationPreferences;
use Illuminate\Notifications\Channels\BroadcastChannel;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            if (! config('notifications.push.enabled')
                || ! config('services.webpush.public_key')
                || ! config('services.webpush.private_key')
                || ! $event->notifiable instanceof User) {
                return;
            }

            if ($event->notification instanceof MessageReceivedNotification
                && in_array($event->channel, ['broadcast', BroadcastChannel::class], true)) {
                if (NotificationPreferences::allows($event->notifiable->pushNotificationSettings, MessageReceivedNotification::class)) {
                    $this->queueWebPush($event->notifiable, [
                        'title' => config('app.name'),
                        'body' => __('notifications.chat.message_received', locale: $event->notifiable->language),
                        'url' => '/messenger',
                    ]);
                }

                return;
            }

            if (! in_array($event->channel, ['database', DatabaseChannel::class, DeduplicatedDatabaseChannel::class], true)
                || ! $event->response instanceof \Illuminate\Database\Eloquent\Model
                || ! NotificationPreferences::allows($event->notifiable->pushNotificationSettings, (string) $event->response->type)
                || ! is_array($event->response->data)) {
                return;
            }

            $data = $event->response->data;
            $entity = $data['entity'] ?? [];
            $url = match (true) {
                isset($entity['hash_id']) => '/publication/'.$entity['hash_id'],
                isset($entity['post_hash_id']) => '/publication/'.$entity['post_hash_id'],
                isset($entity['story_uuid']) => '/stories/'.$entity['story_uuid'],
                isset($entity['username']) => '/@'.$entity['username'],
                default => '/',
            };
            $message = __('notifications.'.($data['message_group'] ?? '').'.'.($data['message_key'] ?? ''), $data['message_params'] ?? [], $event->notifiable->language);

            $this->queueWebPush($event->notifiable, [
                'title' => $data['actor']['name'] ?? config('app.name'),
                'body' => $message,
                'url' => $url,
            ]);
        });
    }

    private function queueWebPush(User $user, array $payload): void
    {
        try {
            SendWebPushNotification::dispatch($user->id, $payload);
        } catch (\Throwable $exception) {
            Log::warning('Could not queue Web Push delivery.', ['exception' => $exception->getMessage()]);
        }
    }
}
