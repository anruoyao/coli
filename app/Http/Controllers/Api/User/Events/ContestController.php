<?php

namespace App\Http\Controllers\Api\User\Events;

use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaVisibility;
use App\Models\Contest;
use App\Models\ContestEntry;
use App\Models\Post;
use App\Models\User;
use App\Services\Collection\CollectionPosts;
use App\Services\Events\ContestRanking;
use App\Services\Events\ContestWorkflow;
use App\Services\Events\EventMedia;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContestController
{
    use SupportsApiResponses;

    public function show(Request $request, Contest $contest): JsonResponse
    {
        $contest = $this->published($contest)->load(['event.cover', 'cover']);
        $viewer = $request->user('sanctum');
        $mine = $viewer ? $contest->entries()->where('user_id', $viewer->id)->orderByDesc('id')->get(['id', 'title', 'status']) : [];

        return $this->privateResponse(['data' => [
            'title' => $contest->title, 'slug' => $contest->slug, 'brief' => $contest->brief, 'rules' => $contest->rules,
            'status' => $contest->status, 'cover' => EventMedia::imageUrl($contest->cover ?? $contest->event->cover),
            'event' => $contest->event->only(['title', 'slug']), 'starts_at' => $contest->starts_at->toIso8601String(),
            'entry_deadline' => $contest->entry_deadline->toIso8601String(), 'ends_at' => $contest->ends_at->toIso8601String(),
            'accepts_entries' => $contest->acceptsEntries(), 'accepts_votes' => $contest->acceptsVotes(),
            'is_judge' => $viewer && $contest->judges()->whereKey($viewer->id)->exists(),
            'accepts_scores' => $contest->acceptsScores(), 'signed_in' => $viewer !== null, 'my_entries' => $mine,
            'max_entries_per_user' => $contest->max_entries_per_user, 'judge_weight' => $contest->judge_weight,
            'judging_mode' => $contest->judging_mode,
        ]]);
    }

    public function entries(Request $request, Contest $contest): JsonResponse
    {
        $contest = $this->published($contest);
        $viewer = $request->user('sanctum');
        $entries = $this->visibleEntries($contest, $viewer)->with(['post.user', 'post.media' => fn ($media) => $media
            ->where('visibility', MediaVisibility::VISIBLE)->where('status', MediaStatus::PROCESSED)]);
        if ($contest->status !== 'completed') {
            $entries->withCount('votes');
        }
        if ($viewer) {
            $entries->withExists(['votes as voted' => fn (Builder $votes) => $votes->where('user_id', $viewer->id)]);
        }
        $page = $entries->orderByDesc('id')->simplePaginate(18);

        return $this->privateResponse(['data' => $page->getCollection()->map(fn (ContestEntry $entry) => [
            'id' => $entry->id, 'title' => $entry->title, 'post_hash' => $entry->post->hash_id,
            'author' => $entry->post->user->name,
            'cover' => $entry->post->media->map(EventMedia::imageUrl(...))->filter()->first(),
            'public_votes' => $entry->votes_count ?? $entry->public_votes, 'voted' => (bool) $entry->voted,
        ]), 'more' => $page->hasMorePages()]);
    }

    public function rankings(Request $request, Contest $contest, ContestRanking $ranking): JsonResponse
    {
        $contest = $this->published($contest);
        $visible = $this->visibleEntries($contest, $request->user('sanctum'))->getQuery();
        if ($contest->status === 'completed') {
            $page = $visible->whereNotNull('rank')->orderBy('rank')->orderBy('id')->simplePaginate(25);
            $results = $page->getCollection();
            $more = $page->hasMorePages();
        } else {
            $page = max(1, $request->integer('page', 1));
            $ids = $visible->pluck('id')->flip();
            $ranked = $ranking->calculate($contest)->filter(fn (ContestEntry $entry) => $ids->has($entry->id));
            $results = $ranked->forPage($page, 25);
            $more = $ranked->count() > $page * 25;
        }

        return $this->privateResponse(['data' => $results->values()->map(fn (ContestEntry $entry) => $entry->only([
            'id', 'title', 'judge_score', 'public_votes', 'combined_score', 'rank',
        ])), 'more' => $more, 'locked' => $contest->status === 'completed']);
    }

    public function posts(Request $request, Contest $contest): JsonResponse
    {
        $contest = $this->published($contest);
        $posts = EventMedia::publicPosts(Post::query())->where('user_id', $request->user()->id)
            ->whereNotIn('id', $contest->entries()->whereNotNull('post_id')->select('post_id'))
            ->latest('id')->simplePaginate(20, ['id', 'content']);

        return $this->privateResponse(['data' => $posts->getCollection()->map(fn (Post $post) => [
            'id' => $post->id, 'label' => Str::limit(strip_tags($post->content), 90), 'hash' => $post->hash_id,
        ]), 'more' => $posts->hasMorePages()]);
    }

    public function submit(Request $request, Contest $contest, ContestWorkflow $workflow): JsonResponse
    {
        $data = $request->validate(['post_id' => ['required', 'integer', 'min:1'], 'title' => ['required', 'string', 'max:255']]);
        $entry = $workflow->submit($contest, $request->user(), $data['post_id'], $data['title']);

        return $this->responseSuccess(['data' => $entry->only(['id', 'title', 'status'])], 201);
    }

    public function withdraw(Request $request, Contest $contest, int $entry, ContestWorkflow $workflow): JsonResponse
    {
        $workflow->withdraw($contest, $request->user(), $entry);

        return $this->responseSuccess(['data' => null]);
    }

    public function vote(Request $request, Contest $contest, int $entry, ContestWorkflow $workflow): JsonResponse
    {
        $voted = $request->isMethod('PUT');
        $total = $workflow->vote($contest, $request->user(), $entry, $voted);

        return $this->responseSuccess(['data' => ['public_votes' => $total, 'voted' => $voted]]);
    }

    public function judge(Request $request, Contest $contest): JsonResponse
    {
        $contest = $this->published($contest);
        $viewer = $request->user();
        abort_unless($contest->judges()->whereKey($viewer->id)->exists(), 403);
        $page = $this->visibleEntries($contest, $viewer)->with(['post', 'scores' => fn ($scores) => $scores->where('judge_id', $viewer->id)])
            ->orderBy('id')->simplePaginate(18);

        return $this->privateResponse(['data' => $page->getCollection()->map(fn (ContestEntry $entry) => [
            'id' => $entry->id, 'title' => $entry->title, 'post_hash' => $entry->post->hash_id,
            'rating' => $entry->scores->first()?->only(['score', 'comment']),
        ]), 'more' => $page->hasMorePages()]);
    }

    public function score(Request $request, Contest $contest, int $entry, ContestWorkflow $workflow): JsonResponse
    {
        $data = $request->validate(['score' => ['required', 'numeric', 'between:0,10', 'decimal:0,2'], 'comment' => ['nullable', 'string', 'max:2000']]);
        $workflow->score($contest, $request->user(), $entry, $data + ['comment' => null]);

        return $this->responseSuccess(['data' => null]);
    }

    private function published(Contest $contest): Contest
    {
        abort_unless($contest->status !== 'draft' && $contest->event()->published()->exists(), 404);

        return $contest;
    }

    private function visibleEntries(Contest $contest, ?User $viewer)
    {
        return $contest->entries()->eligible()->whereHas('post', fn (Builder $post) => app(CollectionPosts::class)->visibleTo($post, $viewer));
    }

    private function privateResponse(array $data): JsonResponse
    {
        return $this->responseSuccess($data)->header('Cache-Control', 'private, no-store');
    }
}
