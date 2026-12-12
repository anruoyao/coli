<?php

namespace App\Services\Events;

use App\Events\Contests\ContestResultsChanged;
use App\Models\Contest;
use App\Models\ContestEntry;
use App\Models\Post;
use App\Models\User;
use App\Notifications\User\Events\ContestEntryNotification;
use App\Services\Admin\AdminAudit;
use App\Services\Collection\CollectionPosts;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContestWorkflow
{
    public function submit(Contest $contest, User $author, int $postId, string $title): ContestEntry
    {
        return DB::transaction(function () use ($contest, $author, $postId, $title) {
            $contest = $this->lockPublished($contest);
            $this->validate($contest->acceptsEntries(), 'entry', 'entries_closed');

            $post = Post::query()->whereKey($postId)->lockForUpdate()->firstOrFail();
            abort_unless((int) $post->user_id === $author->id, 403);
            $this->validate(EventMedia::publicPosts(Post::whereKey($postId))->exists(), 'post_id', 'post_ineligible');
            $this->validate(! $contest->entries()->where('post_id', $postId)->exists(), 'post_id', 'duplicate_post');
            $this->validate($contest->entries()->where('user_id', $author->id)->count() < $contest->max_entries_per_user,
                'post_id', 'entry_limit');

            return $contest->entries()->create(['post_id' => $postId, 'user_id' => $author->id, 'title' => $title]);
        }, 3);
    }

    public function withdraw(Contest $contest, User $author, int $entryId): void
    {
        DB::transaction(function () use ($contest, $author, $entryId) {
            $contest = $this->lockPublished($contest);
            $entry = $contest->entries()->findOrFail($entryId);
            abort_unless($entry->user_id === $author->id, 403);
            $this->validate($contest->acceptsEntries() && $entry->status !== 'disqualified', 'entry', 'withdrawal_closed');
            $entry->delete();
        }, 3);
    }

    public function vote(Contest $contest, User $voter, int $entryId, bool $voted): int
    {
        return DB::transaction(function () use ($contest, $voter, $entryId, $voted) {
            $contest = $this->lockPublished($contest);
            $this->validate($contest->acceptsVotes(), 'vote', 'votes_closed');
            $entry = $voted ? $this->eligibleEntry($contest, $voter, $entryId) : $contest->entries()->findOrFail($entryId);

            if ($voted) {
                $entry->votes()->firstOrCreate(['user_id' => $voter->id]);
            } else {
                $entry->votes()->where('user_id', $voter->id)->delete();
            }

            $entry->public_votes = $entry->votes()->count();
            $entry->save();
            if ($entry->wasChanged('public_votes')) {
                ContestResultsChanged::dispatch($contest->slug);
            }

            return $entry->public_votes;
        }, 3);
    }

    public function score(Contest $contest, User $judge, int $entryId, array $data): void
    {
        DB::transaction(function () use ($contest, $judge, $entryId, $data) {
            $contest = $this->lockPublished($contest);
            abort_unless($contest->judges()->whereKey($judge->id)->exists(), 403);
            $this->validate($contest->acceptsScores(), 'score', 'scores_closed');
            $entry = $this->eligibleEntry($contest, $judge, $entryId);
            $entry->scores()->updateOrCreate(['judge_id' => $judge->id], $data);
            ContestResultsChanged::dispatch($contest->slug);
        }, 3);
    }

    public function review(Contest $contest, int $entryId, string $status): void
    {
        DB::transaction(function () use ($contest, $entryId, $status) {
            $contest = $this->lockManageable($contest);
            $entry = $contest->entries()->findOrFail($entryId);
            $before = $entry->status;
            if ($before === $status) {
                return;
            }

            $this->validate($status !== 'approved' || $entry->post()->whereIn('posts.id',
                EventMedia::publicPosts(Post::query())->select('id'))->exists(), 'status', 'post_ineligible');
            $entry->update(['status' => $status]);
            AdminAudit::record('events', 'review_entry', 'contest_entry', $entryId, ['before' => $before, 'after' => $status]);
            $this->notify($contest, $entry, $status === 'approved' ? 'approved' : 'rejected');
        }, 3);
    }

    public function assignJudge(Contest $contest, int $userId, ?int $weight): void
    {
        DB::transaction(function () use ($contest, $userId, $weight) {
            $contest = $this->lockManageable($contest);
            $before = $contest->judges()->whereKey($userId)->first()?->pivot->weight;
            if ($before === $weight) {
                return;
            }

            if ($weight === null) {
                $contest->judges()->detach($userId);
                DB::table('judge_scores')->where('judge_id', $userId)
                    ->whereIn('entry_id', $contest->entries()->select('id'))->delete();
            } else {
                User::active()->whereKey($userId)->firstOrFail();
                $contest->judges()->syncWithoutDetaching([$userId => ['weight' => $weight]]);
            }
            AdminAudit::record('events', 'assign_judge', 'contest', $contest->id, [
                'user_id' => $userId, 'before' => $before, 'after' => $weight,
            ]);
        }, 3);
    }

    public function settle(Contest $contest, ContestRanking $ranking): void
    {
        DB::transaction(function () use ($contest, $ranking) {
            $contest = Contest::lockForUpdate()->findOrFail($contest->id);
            if ($contest->status === 'completed') {
                return;
            }

            $this->validate($contest->status !== 'draft' && now()->gte($contest->ends_at), 'status', 'cannot_settle');
            $ranked = $ranking->calculate($contest);
            $ranked->load('user');
            foreach ($ranked as $entry) {
                $entry->save();
                if ($entry->rank <= 3 && $entry->combined_score > 0) {
                    $this->notify($contest, $entry, 'awarded');
                }
            }
            $contest->update(['status' => 'completed']);
            ContestResultsChanged::dispatch($contest->slug);
            AdminAudit::record('events', 'settle_contest', 'contest', $contest->id, [
                'ranked_entries' => $ranked->count(), 'judge_weight' => $contest->judge_weight,
            ]);
        }, 3);
    }

    public function lockManageable(Contest $contest): Contest
    {
        $contest = Contest::lockForUpdate()->findOrFail($contest->id);
        $this->validate($contest->status !== 'completed' && ($contest->status === 'draft' || now()->lt($contest->ends_at)),
            'status', 'contest_locked');

        return $contest;
    }

    private function lockPublished(Contest $contest): Contest
    {
        return Contest::published()->lockForUpdate()->findOrFail($contest->id);
    }

    private function eligibleEntry(Contest $contest, User $viewer, int $entryId): ContestEntry
    {
        return $contest->entries()->eligible()->whereHas('post', fn ($post) => app(CollectionPosts::class)->visibleTo($post, $viewer))
            ->findOrFail($entryId);
    }

    private function notify(Contest $contest, ContestEntry $entry, string $outcome): void
    {
        $entry->user?->notifyNow(new ContestEntryNotification($outcome, $contest->title, $contest->slug, $entry->title, $entry->rank));
    }

    private function validate(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => __('events.'.$message)]);
        }
    }
}
