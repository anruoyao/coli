<?php

namespace Tests\Feature\Notify;

use App\Constants\Notifications;
use App\Enums\User\UserStatus;
use App\Http\Middleware\UserOnlineMiddleware;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class NotificationAggregationTest extends TestCase
{
    use CreatesUsers;
    use DatabaseTransactions {
        beginDatabaseTransaction as private beginIsolatedDatabaseTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        $connection = DB::connection();
        $this->assertContains($connection->getDriverName(), ['mysql', 'mariadb']);
        $this->assertContains($connection->getConfig('host'), ['127.0.0.1', 'localhost', '::1']);
        $this->assertSame('testing', $connection->getDatabaseName());
        $this->assertSame('testing', $connection->getPdo()->query('SELECT DATABASE()')->fetchColumn());

        $this->beginIsolatedDatabaseTransaction();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
    }

    public function test_notifications_group_by_type_object_and_calendar_day_with_actor_details(): void
    {
        $user = $this->makeUser(['status' => UserStatus::ACTIVE]);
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
        $user = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $otherUser = $this->makeUser();
        Sanctum::actingAs($user);
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'post.reacted', 'data' => [],
        ]);
        $otherNotification = $otherUser->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'post.reacted', 'data' => [],
        ]);

        $this->patchJson('/api/notifications/read', ['ids' => [$notification->id, $otherNotification->id]])->assertOk()
            ->assertJsonPath('data.raw', 0);
        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);

        $another = $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'post.reacted', 'data' => [],
        ]);
        $this->patchJson('/api/notifications/read/all')->assertOk()->assertJsonPath('data.raw', 0);
        $this->assertNotNull($another->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_mark_all_updates_unlisted_and_other_category_rows_once_without_rewriting_reads(): void
    {
        $this->freezeSecond();
        $user = $this->makeUser(['status' => UserStatus::ACTIVE]);
        Sanctum::actingAs($user);
        $older = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => Notifications::WALLET_DEPOSIT,
            'created_at' => now()->subDays(2),
            'data' => ['message_group' => 'post', 'message_key' => 'post_reacted', 'message_params' => []],
        ]);
        $alreadyRead = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => Notifications::FOLLOWED,
            'read_at' => now()->subDay(),
            'data' => ['message_group' => 'post', 'message_key' => 'post_reacted', 'message_params' => []],
        ]);
        $existingReadAt = $alreadyRead->fresh()->getRawOriginal('read_at');

        $types = [Notifications::POST_REACTED, Notifications::POST_MENTIONED, Notifications::FOLLOWED, Notifications::MARKETING_PLATFORM];
        $user->notifications()->createMany(array_map(fn (int $index) => [
            'id' => (string) Str::uuid(),
            'type' => $types[$index % count($types)],
            'data' => ['message_group' => 'post', 'message_key' => 'post_reacted', 'message_params' => []],
        ], range(1, 300)));

        $this->getJson('/api/notifications/all')->assertOk()
            ->assertJsonCount(300, 'data')->assertJsonMissing(['id' => $older->id]);
        $this->getJson('/api/notifications/unread/count')->assertOk()->assertJsonPath('data.raw', 301);

        $connection = DB::connection();
        $connection->enableQueryLog();
        try {
            $this->patchJson('/api/notifications/read/all')->assertOk()
                ->assertJsonPath('status', 'success')->assertJsonPath('data.raw', 0);
            $updates = array_filter($connection->getQueryLog(), fn (array $query) => preg_match('/^update `?notifications`? /i', $query['query']));
            $this->assertCount(1, $updates);
        } finally {
            $connection->disableQueryLog();
            $connection->flushQueryLog();
        }

        $firstReadAt = $older->fresh()->getRawOriginal('read_at');
        $this->assertNotNull($firstReadAt);
        $this->assertSame($existingReadAt, $alreadyRead->fresh()->getRawOriginal('read_at'));
        $this->assertSame(302, $user->notifications()->count());
        $this->getJson('/api/notifications/important')->assertOk()->assertJsonPath('data.0.is_read', true);
        $this->getJson('/api/notifications/mentions')->assertOk()->assertJsonPath('data.0.is_read', true);

        $this->travel(1)->minutes();
        $this->patchJson('/api/notifications/read/all')->assertOk()->assertJsonPath('data.raw', 0);
        $this->assertSame($firstReadAt, $older->fresh()->getRawOriginal('read_at'));
    }

    public function test_mark_all_requires_authentication(): void
    {
        $this->patchJson('/api/notifications/read/all')->assertUnauthorized();
    }
}
