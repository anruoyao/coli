<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Actions\Post;

use App\Actions\Comment\DeleteCommentAction;
use App\Actions\Media\DeleteMediaAction;
use App\Enums\Post\PostStatus;
use App\Models\Post;
use App\Models\User;
use App\Services\Collection\CollectionMembershipCleanup;

class DeletePostAction
{
    private Post $postData;

    public function __construct(Post $postData)
    {
        $this->postData = $postData;
    }

    /** @return array<int, array{id: int, user_id: int, count_publication: bool}> */
    public function execute(): array
    {
        $deletedPosts = [];
        $this->deletePostTree($deletedPosts);

        return $deletedPosts;
    }

    /** @param array<int, array{id: int, user_id: int, count_publication: bool}> $deletedPosts */
    private function deletePostTree(array &$deletedPosts): void
    {
        $this->postData->media->each(function ($mediaItem) {
            (new DeleteMediaAction($mediaItem))->execute();
        });

        Post::where('quote_post_id', $this->postData->id)
            ->chunkById(100, function ($quotedPosts) use (&$deletedPosts) {
                foreach ($quotedPosts as $quotedPost) {
                    (new self($quotedPost))->deletePostTree($deletedPosts);
                }
            });

        if ($this->postData->quote_post_id && ($this->postData->status !== PostStatus::DELETED || $this->postData->ad_id)) {
            Post::whereKey($this->postData->quote_post_id)
                ->where('quotes_count', '>', 0)
                ->decrement('quotes_count');
        }

        $this->postData->linkSnapshot()->delete();
        $this->postData->reports()->delete();
        $this->postData->poll()->delete();
        $this->postData->reactions()->delete();
        $this->postData->pins()->delete();

        $this->postData->comments()->chunkById(500, function ($comments) {
            foreach ($comments as $comment) {
                (new DeleteCommentAction($comment))->execute();
            }
        });

        $deletedPosts[] = [
            'id' => $this->postData->id,
            'user_id' => $this->postData->user_id,
            'count_publication' => empty($this->postData->ad_id)
                && in_array($this->postData->status, [PostStatus::ACTIVE, PostStatus::PROCESSING_VIDEO], true),
        ];
        app(CollectionMembershipCleanup::class)->deletePost($this->postData);
    }

    /** @param array<int, array{id: int, user_id: int, count_publication: bool}> $deletedPosts */
    public static function decrementPublicationCounts(array $deletedPosts): void
    {
        $countsByUser = [];

        foreach ($deletedPosts as $deletedPost) {
            if (! $deletedPost['count_publication']) {
                continue;
            }

            $userId = $deletedPost['user_id'];
            $countsByUser[$userId] = ($countsByUser[$userId] ?? 0) + 1;
        }

        foreach ($countsByUser as $userId => $count) {
            $user = User::find($userId);

            if ($user) {
                $user->decrementValue('publications_count', $count);
            }
        }
    }
}
