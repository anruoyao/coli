<?php

namespace Tests\Feature\Notify;

use App\Models\Notification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class NotificationAggregationTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false]);
    }

    public function test_notifications_group_by_type_object_and_calendar_day_with_actor_details(): void
    {
        $user = $this->makeUser();
        $firstActor = $this->makeUser();
        $secondActor = $this->makeUser();
        Sanctum::actingAs($user);

        foreach ([$firstActor, $secondActor] as $actor) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'post.reacted',
                'data' => ['message_group' => 'post', 'message_key' => 'post_reacted', 'message_params' => [],
                    'actor' => ['id' => $actor->id, 'name' => $actor->name], 'entity' => ['id' => 501, 'hash_id' => 'post-hash']],
            ]);
        }

        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'post.reacted',
            'data' => ['message_group' => 'post', 'message_key' => 'post_reacted', 'message_params' => [],
                'actor' => ['id' => $firstActor->id, 'name' => $firstActor->name], 'entity' => ['id' => 502, 'hash_id' => 'other-post']],
        ]);
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'comment.reacted',
            'data' => ['message_group' => 'post', 'message_key' => 'comment_reacted', 'message_params' => [],
                'actor' => ['id' => $firstActor->id, 'name' => $firstActor->name], 'entity' => ['id' => 501, 'hash_id' => 'post-hash']],
        ]);
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'post.reacted',
            'created_at' => today()->subDay()->setTime(12, 0),
            'data' => ['message_group' => 'post', 'message_key' => 'post_reacted', 'message_params' => [],
                'actor' => ['id' => $firstActor->id, 'name' => $firstActor->name], 'entity' => ['id' => 501, 'hash_id' => 'post-hash']],
        ]);

        $response = $this->getJson('/api/notifications/all')->assertOk();
        $groups = $response->json('data');
        $this->assertCount(4, $groups);
        $todayGroup = collect($groups)->first(fn ($group) => $group['type'] === 'post.reacted' && $group['entity']['id'] === 501 && $group['date']['is_today']);
        $this->assertSame(2, $todayGroup['count']);
        $this->assertSame(2, $todayGroup['actor_count']);
        $this->assertCount(2, $todayGroup['items']);
    }

    public function test_mark_read_and_mark_all_read_are_scoped_to_the_signed_in_user(): void
    {
        $user = $this->makeUser();
        $otherUser = $this->makeUser();
        Sanctum::actingAs($user);
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'post.reacted', 'data' => [],
        ]);
        $otherNotification = $otherUser->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'post.reacted', 'data' => [],
        ]);

        $this->patchJson('/api/notifications/read', ['ids' => [$notification->id]])->assertOk();
        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);

        $another = $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'post.reacted', 'data' => [],
        ]);
        $this->patchJson('/api/notifications/read/all')->assertOk();
        $this->assertNotNull($another->fresh()->read_at);
    }
}
