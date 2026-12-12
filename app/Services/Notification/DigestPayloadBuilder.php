<?php

namespace App\Services\Notification;

use App\Models\User;
use App\Models\Post;
use App\Models\Comment;
use App\Models\StoryFrame;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

/**
 * 将窗口期内的聚合批次组装为 Digest 邮件所需的分组数据。
 *
 * 分组规则：
 * - post/comment/story 实体 → 帖子区块（title 取内容摘要）
 * - follow 实体 → 「新粉丝」区块
 * 每区块内互动/评论/提及独立列出；超出配置上限的部分折叠为「以及其他 N 人」，
 * 区块总数超出 entities_per_mail 的部分折叠为「以及其他 N 个帖子/内容」。
 */
class DigestPayloadBuilder
{
    private string $locale;

    private bool $isZh;

    private bool $isJa;

    private int $entityLimit;
    private int $actorLimit;
    private int $commentLimit;

    private Collection $actors;

    private array $entities;

    public function __construct(private User $user, private Collection $batches, private string $period)
    {
        $language = strtolower((string) ($this->user->language ?: app()->getLocale()));

        $this->locale = match (true) {
            str_starts_with($language, 'zh') => 'zh',
            str_starts_with($language, 'ja') => 'ja',
            default => 'en',
        };

        $this->isZh = $this->locale === 'zh';
        $this->isJa = $this->locale === 'ja';
        $this->entityLimit = (int) config('notifications.digest.entities_per_mail', 5);
        $this->actorLimit = (int) config('notifications.digest.actors_per_entity', 6);
        $this->commentLimit = (int) config('notifications.digest.comments_per_entity', 3);
    }

    public function build(): array
    {
        $this->actors = User::query()->whereIn('id', $this->batches->pluck('actor_id')->unique())->get()->keyBy('id');
        foreach (['post' => Post::class, 'comment' => Comment::class, 'story' => StoryFrame::class] as $type => $model) {
            $ids = $this->batches->where('entity_type', $type)->pluck('entity_id')->unique();
            $this->entities[$type] = $ids->isEmpty() ? collect() : $model::whereKey($ids->all())->get()->keyBy('id');
        }

        $sections = [];
        $extraEntities = 0;
        $followLists = [];
        foreach (['followers' => 'user.followed', 'follow_requests' => 'user.followed-requested'] as $key => $type) {
            $ids = $this->batches->where('type', $type)->pluck('actor_id')->unique()->values();
            $followLists[$key] = $ids->take($this->actorLimit)->map(fn ($id) => $this->actorName($id))->all();
            $followLists['extra_'.$key] = max(0, $ids->count() - $this->actorLimit);
        }

        $grouped = $this->batches->where('entity_type', '!=', 'follow')->groupBy(fn ($b) => $b->entity_type . ':' . $b->entity_id);

        foreach ($grouped as $group) {
            $entityType = $group->first()->entity_type;
            $entityId = $group->first()->entity_id;
            $section = $this->buildEntitySection($entityType, (int) $entityId, $group);

            if ($section === null) {
                continue;
            }

            if (count($sections) < $this->entityLimit) {
                $sections[] = $section;
            } else {
                $extraEntities++;
            }
        }

        return [
            'locale' => $this->locale,
            'subject' => $this->buildSubject(),
            'sections' => $sections,
            ...$followLists,
            'period' => $this->period,
            'extra_entities' => $extraEntities,
            'total_actors' => $this->batches->pluck('actor_id')->unique()->count(),
        ];
    }

    private function buildEntitySection(string $entityType, int $entityId, Collection $group): ?array
    {
        $title = $this->resolveEntityTitle($entityType, $entityId);

        $section = [
            'entity_type' => $entityType,
            'title' => $title,
            'reactions' => [],
            'comments' => [],
            'mentions' => [],
            'extra_reactions' => 0,
            'extra_comments' => 0,
        ];

        foreach ($group as $batch) {
            switch ($batch->type) {
                case 'post.reacted':
                case 'comment.reacted':
                    $meta = $batch->meta ?: [];
                    $unifiedId = $meta['reaction'] ?? null;

                    $row = [
                        'actor_name' => $this->actorName($batch->actor_id),
                        'actor_id' => $batch->actor_id,
                    ];

                    if ($unifiedId) {
                        $row['reaction'] = $unifiedId;
                        $row['reaction_img'] = reaction_image_url($unifiedId);
                    }

                    $section['reactions'][] = $row;
                    break;

                case 'post.commented':
                case 'comment.mentioned':
                    $section['comments'][] = [
                        'actor_name' => $this->actorName($batch->actor_id),
                        'actor_id' => $batch->actor_id,
                        'content' => Str::limit((string) ($batch->meta['content'] ?? ''), 80),
                    ];
                    break;

                case 'post.mentioned':
                case 'story.mentioned':
                    $section['mentions'][] = [
                        'actor_name' => $this->actorName($batch->actor_id),
                        'actor_id' => $batch->actor_id,
                    ];
                    break;
            }
        }

        $reactionCount = count($section['reactions']);
        if ($reactionCount > $this->actorLimit) {
            $section['extra_reactions'] = $reactionCount - $this->actorLimit;
            $section['reactions'] = array_slice($section['reactions'], 0, $this->actorLimit);
        }

        $commentCount = count($section['comments']);
        if ($commentCount > $this->commentLimit) {
            $section['extra_comments'] = $commentCount - $this->commentLimit;
            $section['comments'] = array_slice($section['comments'], 0, $this->commentLimit);
        }

        if (empty($section['reactions']) && empty($section['comments']) && empty($section['mentions'])) {
            return null;
        }

        return $section;
    }

    private function resolveEntityTitle(string $entityType, int $entityId): string
    {
        switch ($entityType) {
            case 'post':
                $post = $this->entities['post']->get($entityId);
                return $post && ! empty($post->content)
                    ? Str::limit(html_entity_decode($post->content), 42)
                    : $this->fallbackTitle('post');

            case 'comment':
                $comment = $this->entities['comment']->get($entityId);
                return $comment
                    ? match (true) {
                        $this->isZh => '对评论的互动',
                        $this->isJa => 'コメントへのインタラクション',
                        default => 'Interaction on a comment',
                    } . '「' . Str::limit(html_entity_decode($comment->content), 30) . '」'
                    : $this->fallbackTitle('comment');

            case 'story':
                $story = $this->entities['story']->get($entityId);
                return $story ? Str::limit(html_entity_decode($story->caption ?? ''), 42) : $this->fallbackTitle('story');

            default:
                return $this->fallbackTitle($entityType);
        }
    }

    private function fallbackTitle(string $type): string
    {
        if ($this->isJa) {
            return match ($type) {
                'post' => 'あなたの投稿',
                'comment' => 'あなたのコメント',
                'story' => 'あなたのストーリー',
                default => 'あなたのコンテンツ',
            };
        }

        return $this->isZh
            ? match ($type) {
                'post' => '你的帖子',
                'comment' => '你的评论',
                'story' => '你的故事',
                default => '你的内容',
            }
            : match ($type) {
                'post' => 'Your post',
                'comment' => 'Your comment',
                'story' => 'Your story',
                default => 'Your content',
            };
    }

    private function buildSubject(): string
    {
        return __('notifications.digest.subject_'.$this->period, locale: $this->locale);
    }

    private function actorName(int $actorId): string
    {
        return $this->actors->get($actorId)?->name ?? match (true) {
            $this->isZh => '用户',
            $this->isJa => 'ユーザー',
            default => 'User',
        };
    }

}
