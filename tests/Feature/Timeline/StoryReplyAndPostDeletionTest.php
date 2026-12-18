<?php

namespace Tests\Feature\Timeline;

use App\Actions\Post\DeletePostAction;
use App\Enums\Chat\ChatType;
use App\Enums\Post\PostStatus;
use App\Enums\Post\PostType;
use App\Models\Ad;
use App\Models\Comment;
use App\Models\Reaction;
use App\Enums\Story\StoryPrivacy;
use App\Enums\Story\StoryStatus;
use App\Enums\User\PrivacyPermit;
use App\Enums\User\UserStatus;
use App\Events\User\Chat\MessageReceivedEvent;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Post;
use App\Models\Story;
use App\Models\StoryFrame;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class StoryReplyAndPostDeletionTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers {
        DatabaseTransactions::beginDatabaseTransaction as beginIsolatedDatabaseTransaction;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false]);
    }

    public function beginDatabaseTransaction(): void
    {
        $connection = DB::connection();
        $this->assertContains($connection->getConfig('host'), ['127.0.0.1', 'localhost']);
        $this->assertSame('testing', $connection->getDatabaseName());
        $this->assertSame('testing', $connection->getPdo()->query('SELECT DATABASE()')->fetchColumn());
        $this->beginIsolatedDatabaseTransaction();
    }

    private function makeActiveUser(array $overrides = []): User
    {
        $user = $this->makeUser(array_merge(['status' => UserStatus::ACTIVE->value], $overrides));
        $user->permitSettings()->create(['story_replies' => PrivacyPermit::ALL]);
        return $user;
    }

    private function makeDirectChat(User $sender, User $author): Chat
    {
        $chat = Chat::create([
            'chat_id' => (string) Str::uuid(),
            'type' => ChatType::DIRECT,
            'created_at' => now(),
        ]);
        $chat->addParticipant($sender->id);
        $chat->addParticipant($author->id);
        return $chat;
    }

    private function makeStoryFrame(User $author, array $overrides = []): StoryFrame
    {
        $story = Story::create([
            'story_uuid' => (string) Str::uuid(),
            'user_id' => $author->id,
            'updated_at' => now(),
        ]);

        return StoryFrame::create(array_merge([
            'story_id' => $story->id,
            'content' => 'Story caption',
            'status' => StoryStatus::ACTIVE,
            'privacy' => StoryPrivacy::ALL,
            'meta' => [],
            'created_at' => now(),
            'expires_at' => now()->addHour(),
        ], $overrides));
    }

    public function test_story_reply_requires_author_direct_chat_and_privacy_permission(): void
    {
        $sender = $this->makeActiveUser();
        $author = $this->makeActiveUser();
        $other = $this->makeActiveUser();
        $frame = $this->makeStoryFrame($author);
        $chat = $this->makeDirectChat($sender, $other);

        $this->actingAs($sender, 'sanctum')->postJson('/api/messenger/chats/launcher-send', [
            'chat_id' => $chat->chat_id,
            'content' => 'Reply',
            'payload' => ['type' => 'story', 'id' => $frame->id],
        ])->assertStatus(422);

        $this->assertSame(0, Message::where('chat_id', $chat->id)->count());
    }

    public function test_story_reply_persists_snapshot_before_broadcast_and_uses_frame_content(): void
    {
        $broadcastFactory = \Mockery::mock(\Illuminate\Contracts\Broadcasting\Factory::class);
        $broadcastFactory->shouldReceive('queue')->once();
        $this->app->instance(\Illuminate\Contracts\Broadcasting\Factory::class, $broadcastFactory);
        $broadcastState = null;
        Event::listen(MessageReceivedEvent::class, function (MessageReceivedEvent $event) use (&$broadcastState) {
            try {
                $message = (new \ReflectionProperty($event, 'messageData'))->getValue($event);
                $broadcastState = [
                    'snapshot_loaded' => $message->relationLoaded('linkSnapshot'),
                    'snapshot_id' => $message->getRelation('linkSnapshot')?->id,
                    'snapshot_rows' => DB::table('link_snapshots')
                        ->where('linkable_id', $message->id)
                        ->count(),
                ];
            } catch (\Throwable $exception) {
                $broadcastState = ['listener_error' => $exception->getMessage()];
            }
        });
        $sender = $this->makeActiveUser();
        $author = $this->makeActiveUser();
        $frame = $this->makeStoryFrame($author, ['content' => '<p>Frame caption</p>']);
        $chat = $this->makeDirectChat($sender, $author);

        $this->actingAs($sender, 'sanctum')->postJson('/api/messenger/chats/launcher-send', [
            'chat_id' => $chat->chat_id,
            'content' => 'Reply',
            'payload' => ['type' => 'story', 'id' => $frame->id],
        ])->assertOk();

        $message = Message::where('chat_id', $chat->id)->firstOrFail();
        $this->assertSame('Frame caption', $message->linkSnapshot->description);
        $this->assertNotNull($broadcastState, 'MessageReceivedEvent listener was not called.');
        $this->assertTrue($broadcastState['snapshot_loaded']);
        $this->assertSame(1, $broadcastState['snapshot_rows']);
        $this->assertSame($message->linkSnapshot->id, $broadcastState['snapshot_id']);
        $this->assertSame($message->linkSnapshot->id, $message->load('linkSnapshot')->linkSnapshot->id);
    }

    public function test_story_reply_requires_direct_message_permission_even_when_story_replies_are_allowed(): void
    {
        $sender = $this->makeActiveUser();
        $author = $this->makeActiveUser();
        $author->permitSettings()->update(['direct_messages' => PrivacyPermit::NOBODY]);
        $frame = $this->makeStoryFrame($author);
        $chat = $this->makeDirectChat($sender, $author);

        $this->actingAs($sender, 'sanctum')->postJson('/api/messenger/chats/launcher-send', [
            'chat_id' => $chat->chat_id,
            'content' => 'Reply',
            'payload' => ['type' => 'story', 'id' => $frame->id],
        ])->assertForbidden();

        $this->assertSame(0, Message::where('chat_id', $chat->id)->count());
    }

    public function test_story_reply_permission_is_enforced(): void
    {
        $sender = $this->makeActiveUser();
        $author = $this->makeActiveUser();
        $author->permitSettings()->update(['story_replies' => PrivacyPermit::NOBODY]);
        $frame = $this->makeStoryFrame($author);
        $chat = $this->makeDirectChat($sender, $author);

        $this->actingAs($sender, 'sanctum')->postJson('/api/messenger/chats/launcher-send', [
            'chat_id' => $chat->chat_id,
            'content' => 'Reply',
            'payload' => ['type' => 'story', 'id' => $frame->id],
        ])->assertForbidden();

        $this->assertSame(0, Message::where('chat_id', $chat->id)->count());
    }

    public function test_expired_story_reply_is_rejected(): void
    {
        $sender = $this->makeActiveUser();
        $author = $this->makeActiveUser();
        $frame = $this->makeStoryFrame($author, ['expires_at' => now()->subSecond()]);
        $chat = $this->makeDirectChat($sender, $author);

        $this->actingAs($sender, 'sanctum')->postJson('/api/messenger/chats/launcher-send', [
            'chat_id' => $chat->chat_id,
            'content' => 'Reply',
            'payload' => ['type' => 'story', 'id' => $frame->id],
        ])->assertNotFound();

        $this->assertSame(0, Message::where('chat_id', $chat->id)->count());
    }

    public function test_deleting_nested_quotes_updates_each_authors_publication_and_quote_counts(): void
    {
        $users = [$this->makeActiveUser(), $this->makeActiveUser(), $this->makeActiveUser()];

        $original = $this->makePost($users[0]);
        $firstQuote = $this->makePost($users[1], ['quote_post_id' => $original->id]);
        $deepQuote = $this->makePost($users[2], ['quote_post_id' => $firstQuote->id]);
        foreach ($users as $user) {
            $user->increment('publications_count');
        }
        $original->update(['quotes_count' => 1]);
        $firstQuote->update(['quotes_count' => 1]);

        $deleted = (new DeletePostAction($original))->execute();
        DeletePostAction::decrementPublicationCounts($deleted);

        $this->assertCount(3, $deleted);
        $this->assertSame([1, 1, 1], array_map(fn (array $post) => (int) $post['count_publication'], $deleted));
        $this->assertSame([0, 0, 0], array_map(fn (User $user) => (int) $user->fresh()->publications_count, $users));
        $this->assertNull(Post::find($original->id));
        $this->assertNull(Post::find($firstQuote->id));
        $this->assertNull(Post::find($deepQuote->id));

        $parent = $this->makePost($users[0], ['quotes_count' => 1]);
        $survivingQuote = $this->makePost($users[1], ['quote_post_id' => $parent->id]);
        $deepQuote = $this->makePost($users[2], ['quote_post_id' => $survivingQuote->id]);
        $parent->update(['quotes_count' => 1]);

        $deleted = (new DeletePostAction($survivingQuote))->execute();
        DeletePostAction::decrementPublicationCounts($deleted);
        $this->assertNull(Post::find($deepQuote->id));
        $this->assertSame(0, (int) $parent->fresh()->quotes_count);
    }

    public function test_deleting_processing_video_counts_publication_and_skips_ad_shadow_posts(): void
    {
        $author = $this->makeActiveUser();
        $author->update(['publications_count' => 2]);

        $processingVideo = $this->makePost($author, [
            'type' => PostType::VIDEO,
            'status' => PostStatus::PROCESSING_VIDEO,
        ]);
        $ad = Ad::create([
            'user_id' => $author->id,
            'title' => 'Test ad',
            'content' => 'Test ad content',
            'cta_text' => 'Learn more',
            'target_url' => 'https://example.com',
            'status' => 'published',
            'approval' => 'approved',
            'total_budget' => 100,
            'spent_budget' => 0,
            'price_per_view' => 0.01,
        ]);
        $adShadowPost = $this->makePost($author, ['ad_id' => $ad->id]);
        $draft = $this->makePost($author, ['status' => PostStatus::DRAFT]);

        $deletedDraftPosts = (new DeletePostAction($draft))->execute();
        DeletePostAction::decrementPublicationCounts($deletedDraftPosts);
        $this->assertFalse($deletedDraftPosts[0]['count_publication']);
        $this->assertSame(2, (int) $author->fresh()->publications_count);

        $deletedPosts = (new DeletePostAction($processingVideo))->execute();
        DeletePostAction::decrementPublicationCounts($deletedPosts);
        $this->assertSame(1, (int) $author->fresh()->publications_count);
        $this->assertTrue($deletedPosts[0]['count_publication']);

        $deletedAdPosts = (new DeletePostAction($adShadowPost))->execute();
        DeletePostAction::decrementPublicationCounts($deletedAdPosts);
        $this->assertFalse($deletedAdPosts[0]['count_publication']);
        $this->assertSame(1, (int) $author->fresh()->publications_count);
    }

    public function test_deleting_post_removes_over_five_hundred_comments_and_their_reactions(): void
    {
        $author = $this->makeActiveUser();
        $post = $this->makePost($author);
        $comments = [];
        $reactionIds = [];
        $firstComment = null;
        $lastComment = null;

        for ($index = 0; $index < 501; $index++) {
            $comment = Comment::create([
                'post_id' => $post->id,
                'user_id' => $author->id,
                'content' => 'Comment '.$index,
            ]);
            $comments[] = $comment->id;
            $firstComment ??= $comment;
            $lastComment = $comment;

            if ($index === 0 || $index === 500) {
                $reaction = $comment->reactions()->create([
                    'unified_id' => '1f44d',
                    'users' => [$author->id],
                    'reactions_count' => 1,
                ]);
                $reactionIds[] = $reaction->id;
            }
        }

        $crossBatchReply = Comment::create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'parent_id' => $firstComment->id,
            'content' => 'Reply after the first batch',
        ]);
        $comments[] = $crossBatchReply->id;
        $replyReaction = $crossBatchReply->reactions()->create([
            'unified_id' => '1f44d',
            'users' => [$author->id],
            'reactions_count' => 1,
        ]);
        $reactionIds[] = $replyReaction->id;

        $lastBatchReply = Comment::create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'parent_id' => $lastComment->id,
            'content' => 'Reply beyond the first batch',
        ]);
        $comments[] = $lastBatchReply->id;
        $lastReplyReaction = $lastBatchReply->reactions()->create([
            'unified_id' => '1f44d',
            'users' => [$author->id],
            'reactions_count' => 1,
        ]);
        $reactionIds[] = $lastReplyReaction->id;

        $replyOfReply = Comment::create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'parent_id' => $crossBatchReply->id,
            'content' => 'Reply of reply',
        ]);
        $comments[] = $replyOfReply->id;
        $replyOfReplyReaction = $replyOfReply->reactions()->create([
            'unified_id' => '1f44d',
            'users' => [$author->id],
            'reactions_count' => 1,
        ]);
        $reactionIds[] = $replyOfReplyReaction->id;

        (new DeletePostAction($post))->execute();

        $this->assertSame(0, Comment::whereIn('id', $comments)->count());
        $this->assertSame(0, Reaction::whereIn('id', $reactionIds)->count());
    }

    private function makePost(User $user, array $overrides = []): Post
    {
        return Post::create(array_merge([
            'user_id' => $user->id,
            'type' => PostType::TEXT,
            'status' => PostStatus::ACTIVE,
            'content' => 'Post '.uniqid(),
        ], $overrides));
    }
}
