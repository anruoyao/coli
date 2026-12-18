<?php

declare(strict_types=1);

namespace Tests\Feature\Messenger;

use App\Enums\Chat\ChatType;
use App\Enums\Chat\MessageType;
use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\NotificationType;
use App\Enums\User\PrivacyPermit;
use App\Enums\User\UserRole;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Events\Media\MediaCreatedEvent;
use App\Events\Media\MediaDeletedEvent;
use App\Events\User\Chat\MessageDeletedEvent;
use App\Events\User\Chat\MessageReadEvent;
use App\Events\User\Chat\MessageReceivedEvent;
use App\Models\Block;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use App\Notifications\User\Chat\MessageReceivedNotification;
use App\Services\Filesystem\RoundRobin\RoundRobinService;
use App\Services\Filesystem\Upload\ImageUploadService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

final class MessengerContractTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers {
        DatabaseTransactions::beginDatabaseTransaction as beginIsolatedDatabaseTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        // Never start a transaction on the application's production database.
        $connection = DB::connection();
        $this->assertContains($connection->getDriverName(), ['mysql', 'mariadb']);
        $this->assertContains($connection->getConfig('host'), ['127.0.0.1', 'localhost']);
        $this->assertSame('testing', $connection->getDatabaseName());
        $this->assertSame('testing', $connection->getPdo()->query('SELECT DATABASE()')->fetchColumn());

        $this->beginIsolatedDatabaseTransaction();
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['security.app_key.enabled' => false, 'broadcasting.default' => 'null']);
        Event::fake([
            MessageReceivedEvent::class,
            MessageReadEvent::class,
            MessageDeletedEvent::class,
            MediaCreatedEvent::class,
            MediaDeletedEvent::class,
        ]);
        Notification::fake();
    }

    public function test_direct_chat_can_be_created_and_reopened_with_text_reply_and_read_receipt(): void
    {
        $sender = $this->activeUser();
        $recipient = $this->activeUser(['bio' => 'Recipient biography']);

        $chatId = $this->actingAs($sender, 'sanctum')
            ->postJson('/api/messenger/chats/create', ['user_id' => $recipient->id])
            ->assertOk()->json('data.chat_id');
        $this->assertTrue(Str::isUuid($chatId));
        $this->postJson('/api/messenger/chats/launch', ['user_id' => $recipient->id])
            ->assertOk()->assertJsonPath('data.chat_id', $chatId);
        $this->getJson('/api/messenger/chats')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/messenger/chat/{$chatId}")->assertOk()
            ->assertJsonPath('data.chat_info.description', 'Recipient biography')
            ->assertJsonPath('data.meta.permissions.can_send_message', true);

        $this->postJson('/api/messenger/send', ['chat_id' => $chatId, 'content' => 'Hi <b>there</b>'])
            ->assertOk();
        $this->getJson('/api/messenger/chats')->assertOk()->assertJsonPath('data.0.chat_id', $chatId)
            ->assertJsonPath('data.0.unread_messages_count.raw', 0)
            ->assertJsonPath('data.0.last_message', 'Hi &lt;b&gt;there&lt;/b&gt;')
            ->assertJsonPath('data.0.last_message_type', 'text');
        $messageId = $this->getJson("/api/messenger/chat/{$chatId}/messages")
            ->assertOk()->assertJsonCount(1, 'data')->json('data.0.id');

        $this->actingAs($recipient, 'sanctum');
        $this->getJson('/api/messenger/chats')->assertOk()
            ->assertJsonPath('data.0.unread_messages_count.raw', 1);
        $this->getJson('/api/messenger/unread/count')->assertOk()->assertJsonPath('data.raw', 1);
        $this->getJson("/api/messenger/chat/{$chatId}/read")->assertOk()
            ->assertJsonPath('data.status_updated', true);
        $this->getJson('/api/messenger/unread/count')->assertOk()->assertJsonPath('data.raw', 0);
        $this->getJson("/api/messenger/chat/{$chatId}/read")->assertOk()
            ->assertJsonPath('data.status_updated', false);
        Event::assertDispatched(MessageReadEvent::class);

        $this->postJson('/api/messenger/send', [
            'chat_id' => $chatId,
            'content' => 'A reply',
            'parent_id' => $messageId,
        ])->assertOk();
        $this->getJson("/api/messenger/chat/{$chatId}/messages")
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.relations.parent.id', $messageId)
            ->assertJsonPath('data.1.relations.parent.user.id', $sender->id)
            ->assertJsonPath('data.1.meta.permissions.can_edit', false);

        $this->actingAs($sender, 'sanctum')->getJson("/api/messenger/chat/{$chatId}")
            ->assertOk()->assertJsonPath('data.relations.participants.0.user_id', $recipient->id);
        Event::assertDispatchedTimes(MessageReceivedEvent::class, 2);
    }

    public function test_recipient_search_includes_readers_and_respects_search_and_dm_privacy(): void
    {
        $token = 'contact'.uniqid();
        $sender = $this->activeUser(['username' => $token.'_self']);
        $reader = $this->activeUser(['username' => $token, 'type' => UserType::READER]);
        $author = $this->activeUser(['first_name' => $token, 'type' => UserType::AUTHOR]);
        $privateDm = $this->activeUser(['username' => $token.'_private_dm']);
        $privateDm->permitSettings()->update(['direct_messages' => PrivacyPermit::NOBODY]);
        $privateSearch = $this->activeUser(['username' => $token.'_private_search']);
        $privateSearch->privacySettings()->create(['search_privacy' => true]);
        $blocked = $this->activeUser(['username' => $token.'_blocked']);
        $blocker = $this->activeUser(['username' => $token.'_blocker']);
        Block::create(['blocker_id' => $sender->id, 'blocked_id' => $blocked->id]);
        Block::create(['blocker_id' => $blocker->id, 'blocked_id' => $sender->id]);
        $this->activeUser(['username' => $token.'_inactive', 'status' => UserStatus::SUSPENDED]);

        $this->actingAs($sender, 'sanctum');
        $url = '/api/messenger/chats/recipients';
        $results = $this->getJson($url.'?q='.urlencode('@'.$token))->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $reader->id)->assertJsonPath('data.0.meta.can_message', true)
            ->json('data');
        $this->assertEqualsCanonicalizing([$reader->id, $author->id, $privateDm->id], array_column($results, 'id'));
        $this->assertFalse(collect($results)->firstWhere('id', $privateDm->id)['meta']['can_message']);
        $this->getJson($url.'?q='.urlencode($token.' User'))->assertOk()->assertJsonPath('data.0.id', $author->id);
        $this->getJson($url.'?q='.urlencode($token.'%'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($url.'?q=')->assertUnprocessable();
        $this->getJson($url.'?q=@')->assertUnprocessable();
        $this->getJson($url.'?q='.str_repeat('a', 101))->assertUnprocessable();
    }

    public function test_recipient_search_and_messenger_history_require_authentication(): void
    {
        $this->getJson('/api/messenger/chats/recipients?q=anyone')->assertUnauthorized();
        $this->getJson('/api/messenger/chats')->assertUnauthorized();
    }

    public function test_message_cursor_pages_are_chronological_and_exclude_locally_hidden_messages(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $outsider = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        $time = now()->startOfSecond();
        $ids = [];

        // All messages share a timestamp to exercise the stable id ordering.
        for ($index = 1; $index <= 67; $index++) {
            $ids[] = $this->message($chat, $sender, [
                'content' => 'Message '.$index,
                'created_at' => $time,
            ])->id;
        }

        $url = "/api/messenger/chat/{$chat->chat_id}/messages";
        $this->actingAs($reader, 'sanctum')->deleteJson('/api/messenger/chat/message/delete', [
            'message_id' => $ids[40],
        ])->assertOk();
        unset($ids[40]);
        $ids = array_values($ids);

        $latest = $this->getJson($url)->assertOk()->assertJsonCount(30, 'data')
            ->assertJsonPath('meta.has_more', true);
        $this->assertSame(array_slice($ids, -30), array_column($latest->json('data'), 'id'));
        $cursor = $latest->json('meta.next_before_id');
        $this->assertSame($ids[36], $cursor);

        // A new message arriving between pages must not shift the older page.
        $this->message($chat, $sender, ['created_at' => $time]);
        $middle = $this->getJson($url.'?before_id='.$cursor)->assertOk()->assertJsonCount(30, 'data')
            ->assertJsonPath('meta.has_more', true);
        $this->assertSame(array_slice($ids, 6, 30), array_column($middle->json('data'), 'id'));

        $oldest = $this->getJson($url.'?before_id='.$middle->json('meta.next_before_id'))
            ->assertOk()->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.has_more', false)->assertJsonPath('meta.next_before_id', null);
        $this->assertSame(array_slice($ids, 0, 6), array_column($oldest->json('data'), 'id'));
        $this->getJson($url.'?before_id=0')->assertUnprocessable();
        $this->getJson($url.'?before_id=bad')->assertUnprocessable();
        $this->actingAs($outsider, 'sanctum')->getJson($url.'?before_id='.$cursor)->assertNotFound();

        $this->actingAs($reader, 'sanctum')->getJson("/api/messenger/chat/{$chat->chat_id}/read")
            ->assertOk()->assertJsonPath('data.status_updated', true);
        $this->getJson('/api/messenger/unread/count')->assertOk()->assertJsonPath('data.raw', 0);
    }

    public function test_read_cursor_is_monotonic_scoped_and_does_not_mark_unrendered_messages_read(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $other = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        $first = $this->message($chat, $sender);
        $rendered = $this->message($chat, $sender);
        $path = "/api/messenger/chat/{$chat->chat_id}";
        $participant = $chat->participants()->where('user_id', $reader->id)->firstOrFail();

        $this->actingAs($reader, 'sanctum')->getJson($path.'/messages')->assertOk()
            ->assertJsonPath('data.1.id', $rendered->id);
        // Simulate another message arriving after the history response, before the read request.
        $newer = $this->message($chat, $sender);
        $foreignChat = $this->directChat($other, $reader);
        $foreign = $this->message($foreignChat, $other);

        $this->getJson($path.'/read?through_id='.$rendered->id)->assertOk()
            ->assertJsonPath('data.status_updated', true);
        $this->assertSame($rendered->id, $participant->fresh()->last_read_message_id);
        $this->assertSame(1, $chat->getUnreadMessagesCount());
        Event::assertDispatched(MessageReadEvent::class, fn (MessageReadEvent $event) =>
            $event->broadcastWith()['data']['last_read_message_id'] === $rendered->id);

        $this->getJson($path.'/read?through_id='.$first->id)->assertOk()
            ->assertJsonPath('data.status_updated', false);
        $this->getJson($path.'/read?through_id='.$rendered->id)->assertOk()
            ->assertJsonPath('data.status_updated', false);
        foreach (['0', '-1', 'bad', '1.5', ''] as $invalid) {
            $this->getJson($path.'/read?through_id='.$invalid)->assertUnprocessable();
        }
        $this->getJson($path.'/read?through_id%5B%5D=1')->assertUnprocessable();
        $this->getJson($path.'/read?through_id='.$foreign->id)->assertNotFound();
        $this->getJson($path.'/read?through_id='.PHP_INT_MAX)->assertNotFound();

        $hidden = $this->message($chat, $sender);
        $this->deleteJson('/api/messenger/chat/message/delete', ['message_id' => $hidden->id])->assertOk();
        $this->getJson($path.'/read?through_id='.$hidden->id)->assertNotFound();
        $this->actingAs($other, 'sanctum')->getJson($path.'/read?through_id='.$newer->id)->assertNotFound();
        $this->assertSame($rendered->id, $participant->fresh()->last_read_message_id);
        Event::assertDispatchedTimes(MessageReadEvent::class, 1);

        // Existing callers without a cursor still mark through the latest locally visible row.
        $this->actingAs($reader, 'sanctum')->getJson($path.'/read')->assertOk()
            ->assertJsonPath('data.status_updated', true);
        $this->assertSame($newer->id, $participant->fresh()->last_read_message_id);
        $this->assertSame(0, $chat->getUnreadMessagesCount());

        $tombstone = $this->message($chat, $sender, ['is_deleted' => true, 'content' => '']);
        $this->getJson($path.'/read?through_id='.$tombstone->id)->assertOk()
            ->assertJsonPath('data.status_updated', true);
        $this->assertSame($tombstone->id, $participant->fresh()->last_read_message_id);
        Event::assertDispatchedTimes(MessageReadEvent::class, 3);
    }

    public function test_reactions_and_deletions_are_scoped_to_the_visible_chat_members(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $outsider = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        $message = $this->message($chat, $sender);
        $reaction = ['message_id' => $message->id, 'unified_id' => '1f44d'];

        $this->actingAs($outsider, 'sanctum');
        $this->postJson('/api/messenger/chat/message/add-reaction', $reaction)->assertNotFound();
        $this->deleteJson('/api/messenger/chat/message/delete', ['message_id' => $message->id])
            ->assertNotFound();

        $this->actingAs($reader, 'sanctum');
        $this->postJson('/api/messenger/chat/message/add-reaction', $reaction)->assertOk()
            ->assertJsonPath('data.0.unified_id', '1f44d')->assertJsonPath('data.0.has_reacted', true);
        $this->postJson('/api/messenger/chat/message/add-reaction', $reaction)->assertOk()
            ->assertJsonCount(0, 'data');
        $this->deleteJson('/api/messenger/chat/message/delete', [
            'message_id' => $message->id,
            'payload' => ['delete_for_all' => true],
        ])->assertOk()->assertJsonPath('data.is_global_delete', false);
        $this->assertFalse($message->fresh()->is_deleted);
        $this->postJson('/api/messenger/chat/message/add-reaction', $reaction)->assertNotFound();

        $this->actingAs($sender, 'sanctum')->deleteJson('/api/messenger/chat/message/delete', [
            'message_id' => $message->id,
            'payload' => ['delete_for_all' => true],
        ])->assertOk()->assertJsonPath('data.is_global_delete', true);
        $this->assertTrue($message->fresh()->is_deleted);
        $this->postJson('/api/messenger/chat/message/add-reaction', $reaction)->assertNotFound();
        Event::assertDispatched(MessageDeletedEvent::class);
    }

    public function test_global_delete_removes_message_payload_and_preserves_a_scrubbed_reply_tombstone(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        $parent = $this->message($chat, $sender, [
            'content' => 'Original caption',
            'type' => MessageType::IMAGE,
            'text_language' => 'en',
        ]);
        $disk = 'messenger-deletion-fixtures';
        Storage::fake($disk);
        Storage::disk($disk)->put('deleted-image.png', 'fixture');
        $parent->media()->create([
            'source_path' => 'deleted-image.png',
            'type' => MediaType::IMAGE,
            'status' => MediaStatus::PROCESSED,
            'disk' => $disk,
        ]);
        $parent->linkSnapshot()->create([
            'title' => 'Original link',
            'description' => 'Original description',
            'url' => 'https://example.com/original-link',
            'metadata' => [],
        ]);
        $url = "/api/messenger/chat/{$chat->chat_id}/messages";

        $this->actingAs($reader, 'sanctum')->postJson('/api/messenger/chat/message/add-reaction', [
            'message_id' => $parent->id, 'unified_id' => '1f44d',
        ])->assertOk();
        $this->postJson('/api/messenger/send', [
            'chat_id' => $chat->chat_id, 'parent_id' => $parent->id, 'content' => 'A reply',
        ])->assertOk();
        $replyId = $this->getJson($url)->assertOk()
            ->assertJsonPath('data.1.relations.parent.content', 'Original caption')
            ->json('data.1.id');

        $this->actingAs($sender, 'sanctum')->deleteJson('/api/messenger/chat/message/delete', [
            'message_id' => $parent->id, 'payload' => ['delete_for_all' => true],
        ])->assertOk()->assertJsonPath('data.is_global_delete', true);
        $this->assertTrue($parent->fresh()->is_deleted);
        $this->assertSame('', $parent->fresh()->content);
        $this->assertFalse($parent->reactions()->exists());
        $this->assertFalse($parent->media()->exists());
        $this->assertFalse($parent->linkSnapshot()->exists());
        Storage::disk($disk)->assertMissing('deleted-image.png');

        $this->actingAs($reader, 'sanctum')->getJson($url)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.meta.is_deleted', true)
            ->assertJsonPath('data.0.meta.is_translatable', false)
            ->assertJsonPath('data.0.content', '')
            ->assertJsonPath('data.0.relations.media', [])
            ->assertJsonPath('data.0.relations.reactions', [])
            ->assertJsonMissingPath('data.0.relations.link_snapshot')
            ->assertJsonPath('data.1.content', 'A reply')
            ->assertJsonPath('data.1.relations.parent.id', $parent->id)
            ->assertJsonPath('data.1.relations.parent.meta.is_deleted', true)
            ->assertJsonPath('data.1.relations.parent.content', '')
            ->assertJsonPath('data.1.relations.parent.relations.media', []);

        $this->deleteJson('/api/messenger/chat/message/delete', [
            'message_id' => $replyId, 'payload' => ['delete_for_all' => true],
        ])->assertOk();
        $this->actingAs($sender, 'sanctum')->getJson($url)->assertOk()
            ->assertJsonPath('data.1.meta.is_deleted', true)
            ->assertJsonPath('data.1.has_parent', false)
            ->assertJsonPath('data.1.relations.parent', null);
    }

    public function test_deleted_records_never_expose_residual_body_reactions_or_reply_media(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        // Simulate a legacy tombstone with data left behind (e.g. concurrent reaction/storage cleanup failure).
        $parent = $this->message($chat, $sender, [
            'is_deleted' => true,
            'content' => 'Sensitive residual body',
            'type' => MessageType::IMAGE,
            'text_language' => 'en',
        ]);
        $parent->reactions()->create([
            'unified_id' => '1f44d', 'reactions_count' => 1, 'users' => [$reader->id],
        ]);
        $disk = 'messenger-deletion-fixtures';
        Storage::fake($disk);
        $parent->media()->create([
            'source_path' => 'sensitive-residual-image.png',
            'type' => MediaType::IMAGE,
            'status' => MediaStatus::PROCESSED,
            'disk' => $disk,
        ]);
        $parent->linkSnapshot()->create([
            'title' => 'Sensitive residual link',
            'description' => 'Residual description',
            'url' => 'https://example.com/residual-link',
            'metadata' => [],
        ]);
        $reply = $this->message($chat, $reader, ['parent_id' => $parent->id]);
        $url = "/api/messenger/chat/{$chat->chat_id}/messages";

        foreach ([$sender, $reader] as $participant) {
            $this->actingAs($participant, 'sanctum')->getJson($url)->assertOk()
                ->assertJsonPath('data.0.content', '')
                ->assertJsonPath('data.0.meta.is_deleted', true)
                ->assertJsonPath('data.0.meta.is_translatable', false)
                ->assertJsonPath('data.0.relations.reactions', [])
                ->assertJsonPath('data.0.relations.media', [])
                ->assertJsonMissingPath('data.0.relations.link_snapshot')
                ->assertJsonPath('data.1.relations.parent.meta.is_deleted', true)
                ->assertJsonPath('data.1.relations.parent.content', '')
                ->assertJsonPath('data.1.relations.parent.relations.media', []);
        }

        // Local deletion removes the quote only for the viewer who hid it.
        $this->actingAs($reader, 'sanctum')->deleteJson('/api/messenger/chat/message/delete', [
            'message_id' => $parent->id,
        ])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reply->id)
            ->assertJsonPath('data.0.has_parent', false)
            ->assertJsonPath('data.0.relations.parent', null);
        $this->actingAs($sender, 'sanctum')->getJson($url)->assertOk()
            ->assertJsonPath('data.1.relations.parent.id', $parent->id);
    }

    public function test_local_deletion_leaves_snapshot_intact_and_unread_counts_match_visible_history(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        $first = $this->message($chat, $sender, ['content' => 'Older visible message']);
        $olderDeleted = $this->message($chat, $sender, ['content' => '', 'is_deleted' => true]);
        $latest = $this->message($chat, $sender, ['content' => 'Link message']);
        $latest->linkSnapshot()->create([
            'title' => 'Shared link',
            'description' => 'Shared description',
            'url' => 'https://example.com/link',
            'metadata' => [],
        ]);
        $this->actingAs($reader, 'sanctum');
        $this->deleteJson('/api/messenger/chat/message/delete', ['message_id' => $latest->id])->assertOk();
        $this->getJson('/api/messenger/chats')->assertOk()
            ->assertJsonPath('data.0.unread_messages_count.raw', 1)
            ->assertJsonPath('data.0.is_deleted', true);
        $this->getJson('/api/messenger/unread/count')->assertOk()->assertJsonPath('data.raw', 1);
        $this->getJson("/api/messenger/chat/{$chat->chat_id}/messages")->assertOk()
            ->assertJsonPath('data.0.id', $first->id)->assertJsonPath('data.1.id', $olderDeleted->id)
            ->assertJsonCount(2, 'data');

        $this->actingAs($sender, 'sanctum')->getJson("/api/messenger/chat/{$chat->chat_id}/messages")
            ->assertOk()->assertJsonPath('data.2.relations.link_snapshot.title', 'Shared link');
    }

    public function test_archive_clear_delete_and_new_messages_restore_a_direct_conversation(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        $this->message($chat, $sender);
        $path = "/api/messenger/chat/{$chat->chat_id}";
        $this->actingAs($reader, 'sanctum');
        $this->deleteJson($path.'/archive')->assertOk();
        $this->getJson('/api/messenger/chats')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/messenger/archive')->assertOk()->assertJsonPath('data.0.chat_id', $chat->chat_id);
        $this->getJson($path)->assertOk()->assertJsonPath('data.meta.is_archived', true);
        $this->deleteJson($path.'/unarchive')->assertOk();
        $this->getJson('/api/messenger/archive')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/messenger/chats')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson($path.'/clear')->assertOk();
        $this->getJson($path.'/messages')->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson($path.'/delete')->assertOk();
        $this->getJson($path)->assertNotFound();

        $this->actingAs($sender, 'sanctum')->postJson('/api/messenger/send', [
            'chat_id' => $chat->chat_id,
            'content' => 'New message after deletion',
        ])->assertOk();
        $this->actingAs($reader, 'sanctum')->getJson('/api/messenger/chats')
            ->assertOk()->assertJsonPath('data.0.chat_id', $chat->chat_id)
            ->assertJsonPath('data.0.last_message', 'New message after deletion');
        $this->getJson($path.'/messages')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_clear_conversation_hides_more_than_one_batch_of_messages(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        $participant = $chat->participants()->where('user_id', $sender->id)->firstOrFail();
        $time = now();

        Message::insert(array_fill(0, 1001, [
            'chat_id' => $chat->id,
            'chat_uuid' => $chat->chat_id,
            'user_id' => $sender->id,
            'participant_id' => $participant->id,
            'content' => 'Fixture batch message',
            'created_at' => $time,
            'updated_at' => $time,
        ]));

        $path = "/api/messenger/chat/{$chat->chat_id}";
        $this->actingAs($reader, 'sanctum')->deleteJson($path.'/clear')->assertOk();
        $this->getJson($path.'/messages')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/messenger/unread/count')->assertOk()->assertJsonPath('data.raw', 0);
        $this->assertSame(1001, $chat->messages()->count());
        $this->actingAs($sender, 'sanctum')->getJson($path.'/messages')->assertOk()
            ->assertJsonCount(30, 'data')->assertJsonPath('meta.has_more', true);
    }

    public function test_quick_launcher_updates_read_state_and_notifies_recipient(): void
    {
        $sender = $this->activeUser();
        $recipient = $this->activeUser();
        $this->attachNotificationSettings($recipient, NotificationType::PUSH);
        $chat = $this->directChat($recipient, $sender);
        $this->message($chat, $recipient);

        $this->actingAs($sender, 'sanctum')->postJson('/api/messenger/chats/launcher-send', [
            'chat_id' => $chat->chat_id,
            'content' => 'Quick reply',
        ])->assertOk();
        $this->getJson('/api/messenger/unread/count')->assertOk()->assertJsonPath('data.raw', 0);
        $this->actingAs($recipient, 'sanctum')->getJson('/api/messenger/chats')->assertOk()
            ->assertJsonPath('data.0.last_message', 'Quick reply')->assertJsonPath('data.0.unread_messages_count.raw', 1);
        Notification::assertSentTo($recipient, MessageReceivedNotification::class);
        Event::assertDispatched(MessageReceivedEvent::class);
    }

    public function test_message_received_broadcast_only_contains_invalidation_ids(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $disk = 'messenger-invalidation-fixtures';
        Storage::fake($disk);

        foreach ([$this->directChat($sender, $reader), $this->groupChat($sender, $reader)] as $chat) {
            $parent = $this->message($chat, $reader, ['content' => 'Private quote']);
            $message = $this->message($chat, $sender, [
                'parent_id' => $parent->id,
                'content' => 'Private body',
            ]);
            $this->attachMessageStorageFixture($message, $disk, 'private-photo.png', $reader);
            $message->load(['parent', 'media', 'linkSnapshot', 'reactions']);

            $event = new MessageReceivedEvent($message);
            $this->assertSame('chat.message.received', $event->broadcastAs());
            $this->assertSame('private-App.Models.Chat.'.$chat->chat_id, $event->broadcastOn()[0]->name);
            $this->assertSame(['data' => [
                'chat_uuid' => $chat->chat_id,
                'id' => $message->id,
                'user_id' => $sender->id,
            ]], $event->broadcastWith());
        }
    }

    public function test_direct_chat_with_deleted_participant_can_be_read_but_not_sent_to(): void
    {
        $sender = $this->activeUser();
        $recipient = $this->activeUser();
        $chat = $this->directChat($sender, $recipient);
        $this->message($chat, $sender);
        $chat->removeParticipant($recipient->id);

        $this->actingAs($sender, 'sanctum')->getJson("/api/messenger/chat/{$chat->chat_id}")
            ->assertOk()->assertJsonPath('data.chat_info.id', 0)
            ->assertJsonPath('data.meta.permissions.can_send_message', false);
        $this->getJson("/api/messenger/chat/{$chat->chat_id}/messages")->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/messenger/send', ['chat_id' => $chat->chat_id, 'content' => 'No recipient'])
            ->assertForbidden();
    }

    public function test_block_and_private_dm_settings_are_enforced_by_write_endpoints(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        Block::create(['blocker_id' => $reader->id, 'blocked_id' => $sender->id]);

        $this->actingAs($sender, 'sanctum');
        $this->getJson("/api/messenger/chat/{$chat->chat_id}")->assertOk()
            ->assertJsonPath('data.meta.permissions.can_send_message', false);
        $this->postJson('/api/messenger/chats/create', ['user_id' => $reader->id])->assertForbidden();
        $this->postJson('/api/messenger/chats/launch', ['user_id' => $reader->id])->assertForbidden();
        $this->postJson('/api/messenger/send', ['chat_id' => $chat->chat_id, 'content' => 'Blocked'])
            ->assertForbidden();
        $this->postJson('/api/messenger/chats/launcher-send', [
            'chat_id' => $chat->chat_id, 'content' => 'Blocked launcher',
        ])->assertForbidden();

        Block::where('blocker_id', $reader->id)->delete();
        $reader->permitSettings()->update(['direct_messages' => PrivacyPermit::NOBODY]);
        $this->postJson('/api/messenger/send', ['chat_id' => $chat->chat_id, 'content' => 'Private'])
            ->assertForbidden();
        $this->assertSame(0, $chat->messages()->count());
    }

    public function test_image_upload_persists_media_and_invalid_media_types_are_rejected(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        Storage::fake('messenger-fixtures');
        $this->mock(RoundRobinService::class, function ($mock) {
            $mock->shouldReceive('getNextDisk')->once()->andReturn('messenger-fixtures');
        });
        config(['media.watermark.enabled' => false]);

        $this->actingAs($sender, 'sanctum')->post('/api/messenger/send', [
            'chat_id' => $chat->chat_id,
            'media_type' => 'image',
            'media' => UploadedFile::fake()->image('image.png', 50, 50),
        ], ['Accept' => 'application/json'])->assertOk();

        $message = $chat->messages()->firstOrFail();
        Storage::disk('messenger-fixtures')->assertExists($message->media->source_path);
        $this->getJson('/api/messenger/chats')->assertOk()->assertJsonPath('data.0.last_message_type', 'image');
        $this->actingAs($reader, 'sanctum')->getJson("/api/messenger/chat/{$chat->chat_id}/messages")
            ->assertOk()->assertJsonPath('data.0.type', 'image')
            ->assertJsonPath('data.0.relations.media.type', 'image');
        $this->post('/api/messenger/send', [
            'chat_id' => $chat->chat_id,
            'media_type' => 'audio',
            'media' => UploadedFile::fake()->create('audio.mp3', 10, 'audio/mpeg'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertSame(1, $chat->messages()->count());
    }

    public function test_failed_image_upload_does_not_create_message_or_mark_old_messages_read(): void
    {
        $sender = $this->activeUser();
        $reader = $this->activeUser();
        $chat = $this->directChat($sender, $reader);
        $this->message($chat, $sender);
        $this->mock(RoundRobinService::class, function ($mock) {
            $mock->shouldReceive('getNextDisk')->once()->andReturn('messenger-fixtures');
        });
        $this->mock(ImageUploadService::class, function ($mock) {
            $mock->shouldReceive('load')->once()->andThrow(new RuntimeException('fixture upload failure'));
        });

        $this->actingAs($reader, 'sanctum')->post('/api/messenger/send', [
            'chat_id' => $chat->chat_id,
            'media_type' => 'image',
            'media' => UploadedFile::fake()->image('image.png', 50, 50),
        ], ['Accept' => 'application/json'])->assertStatus(502);
        $this->assertSame(1, $chat->messages()->count());
        $this->getJson('/api/messenger/unread/count')->assertOk()->assertJsonPath('data.raw', 1);
    }

    public function test_group_draft_invitation_and_member_management_contract(): void
    {
        $owner = $this->activeUser();
        $invitee = $this->activeUser();
        $other = $this->activeUser();
        $chatId = $this->actingAs($owner, 'sanctum')->getJson('/api/messenger/groups/create')
            ->assertOk()->assertJsonPath('data.is_draft', true)->json('data.relations.chat.chat_id');
        $this->postJson('/api/messenger/groups/update', [
            'chat_id' => $chatId, 'name' => 'Fixture group', 'description' => 'Group description', 'visibility' => false,
        ])->assertOk()->assertJsonPath('data.visibility', 'hidden')->assertJsonPath('data.is_draft', false);
        $this->getJson('/api/messenger/chats')->assertOk()->assertJsonPath('data.0.chat_id', $chatId);

        $this->postJson('/api/messenger/groups/invite/search', ['chat_id' => $chatId, 'query' => $invitee->username])
            ->assertOk()->assertJsonPath('data.0.id', $invitee->id)->assertJsonPath('data.0.meta.can_invite', true);
        $this->postJson('/api/messenger/groups/invite/send', ['chat_id' => $chatId, 'ids' => [$invitee->id, $other->id]])
            ->assertOk();
        $this->getJson("/api/messenger/groups/{$chatId}/invite/pending")->assertOk()->assertJsonCount(2, 'data');

        $this->actingAs($invitee, 'sanctum')->getJson('/api/messenger/chats/requests/count')
            ->assertOk()->assertJsonPath('data.count', 1);
        $this->getJson('/api/messenger/chats/requests')->assertOk()
            ->assertJsonPath('data.0.relations.chat.chat_id', $chatId);
        $this->getJson("/api/messenger/groups/{$chatId}/show")->assertOk()
            ->assertJsonPath('data.meta.is_invited', true)->assertJsonPath('data.verified', false);
        $this->postJson('/api/messenger/groups/invite/accept', ['chat_id' => $chatId])->assertOk();
        $this->getJson('/api/messenger/chats/requests/count')->assertOk()->assertJsonPath('data.count', 0);
        $this->getJson("/api/messenger/chat/{$chatId}")->assertOk()->assertJsonPath('data.is_group', true);
        $this->postJson('/api/messenger/groups/invite/search', ['chat_id' => $chatId, 'query' => 'Test'])
            ->assertUnauthorized();
        $this->getJson("/api/messenger/groups/{$chatId}/participants")->assertOk()->assertJsonCount(2, 'data');
        $this->postJson('/api/messenger/send', ['chat_id' => $chatId, 'content' => 'Group message'])->assertOk();

        $this->actingAs($other, 'sanctum')->postJson('/api/messenger/groups/invite/decline', ['chat_id' => $chatId])->assertOk();
        $this->getJson('/api/messenger/chats/requests/count')->assertOk()->assertJsonPath('data.count', 0);
        $this->getJson("/api/messenger/chat/{$chatId}/messages")->assertNotFound();

        $this->actingAs($owner, 'sanctum')->postJson('/api/messenger/groups/invite/send', ['chat_id' => $chatId, 'ids' => [$invitee->id]])
            ->assertOk();
        $this->getJson("/api/messenger/groups/{$chatId}/invite/pending")->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($invitee, 'sanctum')->postJson('/api/messenger/groups/leave', ['chat_id' => $chatId])->assertOk();
        $this->getJson("/api/messenger/chat/{$chatId}")->assertNotFound();
        $this->actingAs($owner, 'sanctum')->deleteJson('/api/messenger/groups/delete', ['chat_id' => $chatId])->assertOk();
        $this->getJson("/api/messenger/groups/{$chatId}/show")->assertNotFound();
    }

    public function test_group_invite_search_excludes_blocks_and_search_private_users(): void
    {
        $token = 'invite'.uniqid();
        $owner = $this->activeUser();
        $chat = $this->groupChat($owner);
        $eligible = $this->activeUser(['username' => $token.'_eligible']);
        $blocked = $this->activeUser(['username' => $token.'_blocked']);
        $blocker = $this->activeUser(['username' => $token.'_blocker']);
        $privateSearch = $this->activeUser(['username' => $token.'_hidden']);
        $privateInvite = $this->activeUser(['username' => $token.'_no_invites']);
        Block::create(['blocker_id' => $owner->id, 'blocked_id' => $blocked->id]);
        Block::create(['blocker_id' => $blocker->id, 'blocked_id' => $owner->id]);
        $privateSearch->privacySettings()->create(['search_privacy' => true]);
        $privateInvite->permitSettings()->update(['group_invites' => PrivacyPermit::NOBODY]);

        $results = $this->actingAs($owner, 'sanctum')->postJson('/api/messenger/groups/invite/search', [
            'chat_id' => $chat->chat_id, 'query' => $token,
        ])->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertEqualsCanonicalizing([$eligible->id, $privateInvite->id], array_column($results, 'id'));
        $this->assertTrue(collect($results)->firstWhere('id', $eligible->id)['meta']['can_invite']);
        $this->assertFalse(collect($results)->firstWhere('id', $privateInvite->id)['meta']['can_invite']);
    }

    public function test_group_invite_send_rejects_blocked_and_disallowed_users_even_when_ids_are_known(): void
    {
        $owner = $this->activeUser();
        $chat = $this->groupChat($owner);
        $eligible = $this->activeUser();
        $blocked = $this->activeUser();
        $blocker = $this->activeUser();
        $privateInvite = $this->activeUser();
        $privateSearch = $this->activeUser();
        Block::create(['blocker_id' => $owner->id, 'blocked_id' => $blocked->id]);
        Block::create(['blocker_id' => $blocker->id, 'blocked_id' => $owner->id]);
        $privateInvite->permitSettings()->update(['group_invites' => PrivacyPermit::NOBODY]);
        $privateSearch->privacySettings()->create(['search_privacy' => true]);

        $this->actingAs($owner, 'sanctum');
        foreach ([$blocked, $blocker, $privateInvite] as $denied) {
            $this->postJson('/api/messenger/groups/invite/send', [
                'chat_id' => $chat->chat_id, 'ids' => [$eligible->id, $denied->id],
            ])->assertForbidden()->assertDontSee($denied->username);
            $this->assertSame(0, $chat->invites()->count());
        }

        $this->postJson('/api/messenger/groups/invite/send', [
            'chat_id' => $chat->chat_id, 'ids' => [$eligible->id, $privateSearch->id],
        ])->assertOk();
        $this->assertEqualsCanonicalizing([$eligible->id, $privateSearch->id], $chat->invites()->pending()->pluck('receiver_id')->all());
        $this->actingAs($eligible, 'sanctum')->getJson('/api/messenger/chats/requests')
            ->assertOk()->assertJsonPath('data.0.relations.chat.chat_id', $chat->chat_id);
    }

    public function test_expired_group_invitations_are_not_presented_or_accepted(): void
    {
        $owner = $this->activeUser();
        $invitee = $this->activeUser();
        $chatId = $this->actingAs($owner, 'sanctum')->getJson('/api/messenger/groups/create')
            ->assertOk()->json('data.relations.chat.chat_id');
        $this->postJson('/api/messenger/groups/update', [
            'chat_id' => $chatId, 'name' => 'Fixture group', 'visibility' => true,
        ])->assertOk();
        $this->postJson('/api/messenger/groups/invite/send', ['chat_id' => $chatId, 'ids' => [$invitee->id]])
            ->assertOk();
        Chat::where('chat_id', $chatId)->firstOrFail()->invites()->update(['expires_at' => now()->subSecond()]);

        $this->actingAs($invitee, 'sanctum')->getJson('/api/messenger/chats/requests/count')
            ->assertOk()->assertJsonPath('data.count', 0);
        $this->postJson('/api/messenger/groups/invite/accept', ['chat_id' => $chatId])->assertNotFound();
        $this->getJson("/api/messenger/chat/{$chatId}")->assertNotFound();
    }

    public function test_leaving_group_removes_only_departing_members_messages_and_preserves_other_reply_chains(): void
    {
        $owner = $this->activeUser();
        $departing = $this->activeUser();
        $other = $this->activeUser();
        $chat = $this->groupChat($owner, $departing, $other);
        $parent = $this->message($chat, $departing);
        $ownerReply = $this->message($chat, $owner, ['parent_id' => $parent->id]);
        $nestedReply = $this->message($chat, $other, ['parent_id' => $ownerReply->id]);
        $disk = 'messenger-removal-fixtures';
        Storage::fake($disk);
        $this->attachMessageStorageFixture($parent, $disk, 'departing-parent.png', $owner);
        $this->attachMessageStorageFixture($ownerReply, $disk, 'surviving-reply.png', $other);

        // Exercise a descendant that falls in a later deletion batch. It must still
        // receive its own cleanup rather than disappearing via a parent cascade.
        $time = now();
        Message::insert(array_fill(0, 501, [
            'chat_id' => $chat->id,
            'chat_uuid' => $chat->chat_id,
            'user_id' => $departing->id,
            'participant_id' => $parent->participant_id,
            'content' => 'Batch fixture',
            'created_at' => $time,
            'updated_at' => $time,
        ]));
        $departingReply = $this->message($chat, $departing, ['parent_id' => $parent->id]);
        $otherReply = $this->message($chat, $other, ['parent_id' => $departingReply->id]);
        $this->attachMessageStorageFixture($departingReply, $disk, 'departing-child.png', $other);

        $this->actingAs($departing, 'sanctum')->postJson('/api/messenger/groups/leave', [
            'chat_id' => $chat->chat_id,
        ])->assertOk();
        $this->assertFalse($chat->isParticipant($departing->id));
        $this->assertSame(0, $chat->messages()->where('user_id', $departing->id)->count());
        $this->assertSame(3, $chat->messages()->count());
        $this->assertNull($ownerReply->fresh()->parent_id);
        $this->assertSame($ownerReply->id, $nestedReply->fresh()->parent_id);
        $this->assertNull($otherReply->fresh()->parent_id);

        foreach ([$parent, $departingReply] as $removed) {
            $this->assertFalse($removed->media()->exists());
            $this->assertFalse($removed->linkSnapshot()->exists());
            $this->assertFalse($removed->reactions()->exists());
        }
        Storage::disk($disk)->assertMissing(['departing-parent.png', 'departing-child.png']);
        Storage::disk($disk)->assertExists('surviving-reply.png');
        $this->assertTrue($ownerReply->media()->exists());
        $this->assertTrue($ownerReply->linkSnapshot()->exists());
        $this->assertTrue($ownerReply->reactions()->exists());
        $url = "/api/messenger/chat/{$chat->chat_id}/messages";
        $this->getJson($url)->assertNotFound();
        $this->actingAs($owner, 'sanctum')->getJson($url)->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $ownerReply->id)->assertJsonPath('data.0.has_parent', false)
            ->assertJsonPath('data.1.relations.parent.id', $ownerReply->id)
            ->assertJsonPath('data.2.id', $otherReply->id)->assertJsonPath('data.2.has_parent', false);
    }

    public function test_owner_removing_members_preserves_owner_unrelated_members_and_their_messages(): void
    {
        $owner = $this->activeUser();
        $firstMember = $this->activeUser();
        $secondMember = $this->activeUser();
        $other = $this->activeUser();
        $chat = $this->groupChat($owner, $firstMember, $secondMember, $other);
        $foreignChat = $this->directChat($other, $firstMember);
        $foreign = $this->message($foreignChat, $firstMember);
        $first = $this->message($chat, $firstMember);
        $second = $this->message($chat, $secondMember, ['parent_id' => $first->id]);
        $ownerReply = $this->message($chat, $owner, ['parent_id' => $second->id]);
        $otherReply = $this->message($chat, $other, ['parent_id' => $ownerReply->id]);
        $disk = 'messenger-removal-fixtures';
        Storage::fake($disk);
        $this->attachMessageStorageFixture($first, $disk, 'first-removed.png', $owner);
        $this->attachMessageStorageFixture($second, $disk, 'second-removed.png', $other);
        $this->attachMessageStorageFixture($foreign, $disk, 'foreign-message.png', $other);
        $payload = [
            'chat_id' => $chat->chat_id,
            'ids' => [$first->participant_id, $second->participant_id, $ownerReply->participant_id, $foreign->participant_id],
        ];

        $this->actingAs($other, 'sanctum')->deleteJson('/api/messenger/groups/participant/delete', $payload)
            ->assertUnauthorized();
        $this->assertSame(4, $chat->participants()->count());
        $this->actingAs($owner, 'sanctum')->deleteJson('/api/messenger/groups/participant/delete', $payload)
            ->assertOk();
        $this->assertEqualsCanonicalizing([$owner->id, $other->id], $chat->participants()->pluck('user_id')->all());
        $this->assertSame(2, $chat->messages()->count());
        $this->assertNull($ownerReply->fresh()->parent_id);
        $this->assertSame($ownerReply->id, $otherReply->fresh()->parent_id);
        $this->assertTrue($foreignChat->isParticipant($firstMember->id));
        $this->assertTrue($foreign->media()->exists());
        Storage::disk($disk)->assertExists('foreign-message.png');
        Storage::disk($disk)->assertMissing(['first-removed.png', 'second-removed.png']);
        foreach ([$first, $second] as $removed) {
            $this->assertFalse($removed->media()->exists());
            $this->assertFalse($removed->linkSnapshot()->exists());
            $this->assertFalse($removed->reactions()->exists());
        }
    }

    public function test_group_delete_cleans_up_later_batches_including_cascading_replies(): void
    {
        $owner = $this->activeUser();
        $member = $this->activeUser();
        $chat = $this->groupChat($owner, $member);
        $parent = $this->message($chat, $owner);
        $time = now();
        Message::insert(array_fill(0, 501, [
            'chat_id' => $chat->id,
            'chat_uuid' => $chat->chat_id,
            'user_id' => $owner->id,
            'participant_id' => $parent->participant_id,
            'content' => 'Batch fixture',
            'created_at' => $time,
            'updated_at' => $time,
        ]));
        $lateReply = $this->message($chat, $member, ['parent_id' => $parent->id]);
        $lateRoot = $this->message($chat, $owner);
        $foreignChat = $this->directChat($owner, $member);
        $foreign = $this->message($foreignChat, $member);
        $disk = 'messenger-group-delete-fixtures';
        Storage::fake($disk);
        $this->attachMessageStorageFixture($parent, $disk, 'parent.png', $member);
        $this->attachMessageStorageFixture($lateReply, $disk, 'late-reply.png', $owner);
        $this->attachMessageStorageFixture($lateRoot, $disk, 'late-root.png', $member);
        $this->attachMessageStorageFixture($foreign, $disk, 'other-chat.png', $owner);

        $this->actingAs($owner, 'sanctum')->deleteJson('/api/messenger/groups/delete', [
            'chat_id' => $chat->chat_id,
        ])->assertOk();
        $this->assertNull($chat->fresh());
        $this->assertSame(0, $chat->messages()->count());
        $this->assertSame(0, $chat->participants()->count());
        foreach ([$parent, $lateReply, $lateRoot] as $removed) {
            $this->assertFalse($removed->media()->exists());
            $this->assertFalse($removed->linkSnapshot()->exists());
            $this->assertFalse($removed->reactions()->exists());
        }
        Storage::disk($disk)->assertMissing(['parent.png', 'late-reply.png', 'late-root.png']);
        Storage::disk($disk)->assertExists('other-chat.png');
        $this->assertNotNull($foreign->fresh());
        $this->assertTrue($foreign->media()->exists());
    }

    public function test_hidden_group_details_require_membership_or_current_invitation_but_public_groups_remain_viewable(): void
    {
        $owner = $this->activeUser();
        $member = $this->activeUser();
        $invitee = $this->activeUser();
        $outsider = $this->activeUser();
        $root = $this->activeUser(['role' => UserRole::ROOT]);
        $chatId = $this->actingAs($owner, 'sanctum')->getJson('/api/messenger/groups/create')
            ->assertOk()->json('data.relations.chat.chat_id');
        $path = "/api/messenger/groups/{$chatId}";
        $endpoints = ['show', 'participants', 'recent-joins'];

        // An unpublished draft defaults to public, but is not open to arbitrary viewers.
        $this->actingAs($outsider, 'sanctum');
        foreach ($endpoints as $endpoint) {
            $this->getJson($path.'/'.$endpoint)->assertNotFound();
        }

        $this->actingAs($owner, 'sanctum')->postJson('/api/messenger/groups/update', [
            'chat_id' => $chatId, 'name' => 'Hidden group', 'description' => 'Private description', 'visibility' => false,
        ])->assertOk();
        $this->postJson('/api/messenger/groups/invite/send', [
            'chat_id' => $chatId, 'ids' => [$member->id, $invitee->id],
        ])->assertOk();
        $this->actingAs($member, 'sanctum')->postJson('/api/messenger/groups/invite/accept', [
            'chat_id' => $chatId,
        ])->assertOk();

        foreach ([$owner, $member, $invitee, $root] as $viewer) {
            $this->actingAs($viewer, 'sanctum')->getJson($path.'/show')->assertOk()
                ->assertJsonPath('data.description', 'Private description');
            $this->getJson($path.'/participants')->assertOk()->assertJsonCount(2, 'data');
            $this->getJson($path.'/recent-joins')->assertOk()->assertJsonCount(2, 'data');
        }
        $this->actingAs($invitee, 'sanctum')->getJson("/api/messenger/chat/{$chatId}/messages")->assertNotFound();

        $this->actingAs($outsider, 'sanctum');
        foreach ($endpoints as $endpoint) {
            $this->getJson($path.'/'.$endpoint)->assertNotFound();
        }

        // Declined and expired invitations, and former membership, are not read grants.
        $this->actingAs($invitee, 'sanctum')->postJson('/api/messenger/groups/invite/decline', [
            'chat_id' => $chatId,
        ])->assertOk();
        $this->actingAs($owner, 'sanctum')->postJson('/api/messenger/groups/invite/send', [
            'chat_id' => $chatId, 'ids' => [$outsider->id],
        ])->assertOk();
        Chat::where('chat_id', $chatId)->firstOrFail()->invites()->where('receiver_id', $outsider->id)
            ->update(['expires_at' => now()->subSecond()]);
        $this->actingAs($member, 'sanctum')->postJson('/api/messenger/groups/leave', [
            'chat_id' => $chatId,
        ])->assertOk();
        foreach ([$invitee, $outsider, $member] as $formerViewer) {
            $this->actingAs($formerViewer, 'sanctum');
            foreach ($endpoints as $endpoint) {
                $this->getJson($path.'/'.$endpoint)->assertNotFound();
            }
        }

        $this->actingAs($owner, 'sanctum')->postJson('/api/messenger/groups/update', [
            'chat_id' => $chatId, 'name' => 'Public group', 'visibility' => true,
        ])->assertOk();
        $this->actingAs($outsider, 'sanctum')->getJson($path.'/show')->assertOk()
            ->assertJsonPath('data.visibility', 'public')->assertJsonPath('data.meta.is_participant', false);
        $this->getJson($path.'/participants')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($path.'/recent-joins')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/messenger/chat/{$chatId}/messages")->assertNotFound();
    }

    private function activeUser(array $overrides = []): User
    {
        $user = $this->makeUser(array_merge(['status' => UserStatus::ACTIVE], $overrides));
        $user->permitSettings()->create([
            'direct_messages' => PrivacyPermit::ALL,
            'group_invites' => PrivacyPermit::ALL,
        ]);

        return $user;
    }

    private function directChat(User $first, User $second): Chat
    {
        $chat = Chat::create([
            'chat_id' => (string) Str::uuid(),
            'type' => ChatType::DIRECT,
            'last_activity' => now(),
        ]);
        $chat->addParticipant($first->id);
        $chat->addParticipant($second->id);

        return $chat;
    }

    private function groupChat(User $owner, User ...$members): Chat
    {
        $chat = Chat::create([
            'chat_id' => (string) Str::uuid(),
            'type' => ChatType::GROUP,
            'last_activity' => now(),
        ]);
        $chat->group()->create(['user_id' => $owner->id, 'name' => 'Removal fixture group']);
        foreach ([$owner, ...$members] as $participant) {
            $chat->addParticipant($participant->id);
        }

        return $chat;
    }

    private function attachMessageStorageFixture(Message $message, string $disk, string $path, User $reactor): void
    {
        Storage::disk($disk)->put($path, 'fixture');
        $message->update(['type' => MessageType::IMAGE]);
        $message->media()->create([
            'source_path' => $path,
            'type' => MediaType::IMAGE,
            'status' => MediaStatus::PROCESSED,
            'disk' => $disk,
        ]);
        $message->linkSnapshot()->create([
            'title' => 'Fixture link',
            'description' => 'Fixture description',
            'url' => 'https://example.com/fixture-link',
            'metadata' => [],
        ]);
        $message->reactions()->create([
            'unified_id' => '1f44d', 'reactions_count' => 1, 'users' => [$reactor->id],
        ]);
    }

    private function message(Chat $chat, User $user, array $overrides = []): Message
    {
        return $chat->messages()->create(array_merge([
            'chat_uuid' => $chat->chat_id,
            'user_id' => $user->id,
            'participant_id' => $chat->participants()->where('user_id', $user->id)->firstOrFail()->id,
            'content' => 'Fixture message',
        ], $overrides));
    }
}
