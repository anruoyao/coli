<?php

namespace App\Http\Controllers\Api\User\Creator;

use App\Enums\Post\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\User\Timeline\TimelineResource;
use App\Models\Post;
use App\Models\PostDraft;
use App\Services\Post\ScheduledPostPublisher;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ContentToolsController extends Controller
{
    use SupportsApiResponses;

    public function saveDraft(Request $request, string $key)
    {
        $data = $request->validate([
            'payload' => ['required', 'array'],
            'post_id' => ['sometimes', 'nullable', 'integer', Rule::exists('posts', 'id')->where('user_id', $request->user()->id)],
            'client_updated_at' => ['nullable', 'date'],
        ]);

        $clientUpdatedAt = isset($data['client_updated_at']) ? Carbon::parse($data['client_updated_at']) : now();
        $preciseClientTimestamp = $clientUpdatedAt->copy()->utc()->format('Y-m-d\TH:i:s.u\Z');
        [$draft, $conflict] = DB::transaction(function () use ($request, $key, $data, $clientUpdatedAt, $preciseClientTimestamp) {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->first();
            $draft = PostDraft::query()->where('user_id', $request->user()->id)->where('key', $key)->lockForUpdate()->first();
            $serverUpdatedAt = $draft?->client_updated_at_precise
                ? Carbon::parse($draft->client_updated_at_precise)
                : ($draft?->client_updated_at ?? $draft?->updated_at);
            if ($draft && $serverUpdatedAt && $serverUpdatedAt->greaterThan($clientUpdatedAt)) {
                return [$draft, true];
            }

            $draft ??= new PostDraft(['user_id' => $request->user()->id, 'key' => $key]);
            $draft->fill([
                'payload' => $data['payload'],
                'post_id' => $data['post_id'] ?? null,
                'updated_at' => now(),
                'client_updated_at' => $clientUpdatedAt,
                'client_updated_at_precise' => $preciseClientTimestamp,
            ])->save();

            return [$draft, false];
        });

        return $this->responseSuccess(['data' => $this->draftData($draft) + ['conflict' => $conflict]]);
    }

    public function drafts(Request $request)
    {
        $drafts = PostDraft::query()
            ->where('user_id', $request->user()->id)
            ->latest('updated_at')
            ->get();

        return $this->responseSuccess(['data' => $drafts->map(fn (PostDraft $draft) => $this->draftData($draft))->values()]);
    }

    public function deleteDraft(Request $request, string $key)
    {
        PostDraft::query()->where('user_id', $request->user()->id)->where('key', $key)->delete();

        return $this->responseSuccess(['data' => null]);
    }

    public function calendar(Request $request)
    {
        $month = $request->date('month')?->startOfMonth() ?? now()->startOfMonth();
        abort_if($month->diffInMonths(now()->startOfMonth(), false) > 24, 422);

        $posts = Post::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [PostStatus::DRAFT, PostStatus::SCHEDULED, PostStatus::ACTIVE, PostStatus::PUBLISHED])
            ->where(function ($query) use ($month) {
                $query->whereBetween('scheduled_at', [$month, $month->copy()->endOfMonth()])
                    ->orWhereBetween('published_at', [$month, $month->copy()->endOfMonth()])
                    ->orWhere(function ($query) use ($month) {
                        $query->where('status', PostStatus::DRAFT)
                            ->whereBetween('created_at', [$month, $month->copy()->endOfMonth()]);
                    })
                    ->orWhereExists(function ($query) use ($month): void {
                        $query->selectRaw('1')
                            ->from('post_moderation_decisions as moderation_decisions')
                            ->whereColumn('moderation_decisions.post_id', 'posts.id')
                            ->whereBetween('moderation_decisions.created_at', [$month, $month->copy()->endOfMonth()]);
                    });
            })
            ->with(['media', 'user'])
            ->orderByRaw('COALESCE(scheduled_at, published_at, created_at)')
            ->get();

        $serverDrafts = PostDraft::query()
            ->where('user_id', $request->user()->id)
            ->whereBetween('updated_at', [$month, $month->copy()->endOfMonth()])
            ->latest('updated_at')
            ->get();

        $postIds = $posts->pluck('id')->all();
        $moderationDecisions = $postIds === []
            ? collect()
            : DB::table('post_moderation_decisions')
                ->whereIn('post_id', $postIds)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get(['post_id', 'created_at'])
                ->unique('post_id')
                ->keyBy('post_id');

        $items = collect();
        foreach ($posts as $post) {
            $moderationDecision = $post->status === PostStatus::DRAFT ? $moderationDecisions->get($post->id) : null;
            $date = $post->scheduled_at ?? $post->published_at
                ?? ($moderationDecision ? Carbon::parse($moderationDecision->created_at) : $post->created_at);
            $items->push([
                'id' => $post->id,
                'date' => $this->calendarDate($date),
                'kind' => $post->status === PostStatus::DRAFT ? 'draft' : ($post->status === PostStatus::SCHEDULED ? 'scheduled' : 'published'),
                'status' => $post->status->value,
                'scheduled_at' => $post->scheduled_at?->toIso8601String(),
                'published_at' => $post->published_at?->toIso8601String(),
                'content' => $post->content,
                'media_count' => $post->media->count(),
                'hash_id' => $post->hash_id,
                'can_edit' => true,
                'draft_key' => null,
                'can_cancel' => $post->status === PostStatus::SCHEDULED,
                'can_publish' => $post->status === PostStatus::SCHEDULED,
                'publication_rejection' => $moderationDecision ? [
                    'message' => __('api/editor.forbidden_word_blocked'),
                    'created_at' => Carbon::parse($moderationDecision->created_at)->toIso8601String(),
                ] : null,
            ]);
        }

        foreach ($serverDrafts as $draft) {
            if ($draft->post_id && in_array($draft->post_id, $postIds, true)) {
                continue;
            }

            $items->push([
                'id' => 'draft-'.$draft->id,
                'date' => $draft->updated_at->toDateString(),
                'kind' => 'draft',
                'status' => 'draft',
                'scheduled_at' => null,
                'published_at' => null,
                'content' => data_get($draft->payload, 'content', ''),
                'media_count' => count(data_get($draft->payload, 'relations.media', [])),
                'draft_key' => $draft->key,
                'can_edit' => true,
                'can_cancel' => false,
                'can_publish' => false,
            ]);
        }

        return $this->responseSuccess([
            'data' => $items->sortBy(fn (array $item) => $item['date'].'|'.($item['scheduled_at'] ?? ''))->values(),
            'meta' => ['month' => $month->format('Y-m')],
        ]);
    }

    public function cancelScheduled(Request $request, Post $post)
    {
        abort_unless($post->user_id === $request->user()->id, 403);

        $post = DB::transaction(function () use ($request, $post) {
            $current = Post::query()->lockForUpdate()->findOrFail($post->id);
            abort_unless($current->user_id === $request->user()->id, 403);
            abort_unless($current->status === PostStatus::SCHEDULED, 422);

            $current->update(['status' => PostStatus::DRAFT, 'scheduled_at' => null, 'published_at' => null]);

            return $current;
        }, 3);

        return $this->responseSuccess(['data' => TimelineResource::make($post->load(['media', 'user']))]);
    }

    public function publishNow(Request $request, Post $post, ScheduledPostPublisher $publisher)
    {
        abort_unless($post->user_id === $request->user()->id, 403);
        abort_unless($post->status === PostStatus::SCHEDULED, 422);

        $published = $publisher->publish($post);

        return $this->responseSuccess(['data' => $published ? TimelineResource::make($published->load(['media', 'user'])) : null]);
    }

    private function calendarDate($date): string
    {
        return method_exists($date, 'getGeneric') ? $date->getGeneric() : $date->toDateString();
    }

    private function draftData(PostDraft $draft): array
    {
        return [
            'id' => $draft->id,
            'key' => $draft->key,
            'payload' => $draft->payload,
            'post_id' => $draft->post_id,
            'updated_at' => $draft->updated_at?->toIso8601String(),
            'client_updated_at' => $draft->client_updated_at?->toIso8601String(),
            'client_updated_at_precise' => $draft->client_updated_at_precise,
        ];
    }
}
