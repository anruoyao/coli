<?php

declare(strict_types=1);

namespace App\Services\Censor;

use App\Models\User;
use App\Notifications\System\Moderation\PostPublicationRejectedNotification;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use LogicException;

final class PostPublicationRejectionService
{
    public function rejectLockedPost(Post $post, ForbiddenWordDecision $decision, string $entrypoint): void
    {
        if (! $decision->blocked) {
            throw new LogicException('Only a blocked publication decision can reject a post.');
        }

        if (DB::transactionLevel() === 0) {
            throw new LogicException('Post publication rejection must run inside the post transaction.');
        }

        $post->update([
            'status' => 'draft',
            'scheduled_at' => null,
            'published_at' => null,
        ]);

        DB::table('post_moderation_decisions')->insert([
            'post_id' => $post->id,
            'entrypoint' => $entrypoint,
            'decision' => 'blocked',
            'rule_ids' => json_encode(array_values($decision->ruleIds), JSON_THROW_ON_ERROR),
            'rule_version' => $decision->version,
            'created_at' => now(),
        ]);
    }

    public function notifyAuthor(int $postId, int $userId, string $postHashId): void
    {
        $author = User::query()->find($userId);
        if (! $author) {
            return;
        }

        $author->notify(new PostPublicationRejectedNotification($postId, $postHashId));
    }
}
