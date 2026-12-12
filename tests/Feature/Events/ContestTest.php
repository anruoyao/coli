<?php

namespace Tests\Feature\Events;

use App\Models\Contest;
use App\Models\ContestEntry;
use App\Models\Event;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class ContestTest extends TestCase
{
    use CreatesUsers, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false]);
        $this->freezeTime();
    }

    public function test_submission_checks_window_ownership_status_duplicates_and_limit(): void
    {
        $author = $this->user();
        $other = $this->user();
        $post = $this->makePost($author);
        $contest = $this->contest('submission', ['starts_at' => now()->addMinute()]);
        $url = $this->url($contest, 'entries');
        $this->postJson($url, ['post_id' => $post->id, 'title' => 'Work'])->assertUnauthorized();
        $this->actingAs($author)->postJson($url, ['post_id' => $post->id, 'title' => 'Work'])->assertUnprocessable();
        $contest->update(['starts_at' => now()]);
        $this->postJson($url, ['post_id' => $this->makePost($other)->id, 'title' => 'Work'])->assertForbidden();
        $this->postJson($url, ['post_id' => $this->makePost($author, 'draft')->id, 'title' => 'Work'])->assertUnprocessable();
        $this->getJson($this->url($contest, 'eligible-posts'))->assertOk()->assertJsonCount(1, 'data');
        $entry = $this->postJson($url, ['post_id' => $post->id, 'title' => 'Work'])->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->postJson($url, ['post_id' => $post->id, 'title' => 'Work'])->assertJsonValidationErrors('post_id');
        $this->postJson($url, ['post_id' => $this->makePost($author)->id, 'title' => 'Other work'])->assertJsonValidationErrors('post_id');
        $this->actingAs($other)->deleteJson($url.'/'.$entry)->assertForbidden();
        $this->actingAs($author)->deleteJson($url.'/'.$entry)->assertOk();
        $this->assertDatabaseMissing('contest_entries', ['id' => $entry]);
        $contest->update(['entry_deadline' => now()]);
        $this->postJson($url, ['post_id' => $post->id, 'title' => 'Work'])->assertJsonValidationErrors('entry');
    }

    public function test_vote_is_idempotent_private_and_limited_to_the_voting_window(): void
    {
        $voter = $this->user();
        $contest = $this->contest('voting');
        $entry = $this->entry($contest);
        $url = $this->url($contest, "entries/{$entry->id}/vote");
        $this->putJson($url)->assertUnauthorized();
        $this->actingAs($voter)->putJson($url)->assertOk()->assertExactJson(['status' => 'success', 'code' => 200, 'data' => ['public_votes' => 1, 'voted' => true]]);
        $this->putJson($url)->assertOk()->assertJsonPath('data.public_votes', 1);
        $this->assertSame(1, $entry->votes()->count());
        $this->actingAs($this->user())->getJson($this->url($contest, 'entries'))->assertOk()
            ->assertJsonPath('data.0.public_votes', 1)->assertJsonPath('data.0.voted', false)->assertJsonMissingPath('data.0.votes');
        $this->actingAs($voter)->deleteJson($url)->assertOk()->assertJsonPath('data.public_votes', 0);
        $this->deleteJson($url)->assertOk()->assertJsonPath('data.public_votes', 0);
        $contest->update(['ends_at' => now()]);
        $this->putJson($url)->assertJsonValidationErrors('vote');
    }

    public function test_only_assigned_judges_can_score_and_final_results_are_weighted_tied_and_locked(): void
    {
        $contest = $this->contest('judging');
        $entries = collect([$this->entry($contest), $this->entry($contest), $this->entry($contest)]);
        [$first, $second, $third] = $entries->all();
        $judgeA = $this->user();
        $judgeB = $this->user();
        $admin = $this->user(['role' => 'admin']);
        $settle = route('admin.events.contests.settle', $contest);
        $panel = $this->url($contest, 'judge');
        $this->actingAs($judgeA)->getJson($panel)->assertForbidden();
        $this->putJson($panel.'/'.$first->id, ['score' => 9])->assertForbidden();
        $this->actingAs($admin)->postJson($settle)->assertJsonValidationErrors('status');
        foreach ([[$judgeA, 3], [$judgeB, 1]] as [$judge, $weight]) {
            $this->post(route('admin.events.contests.judges.assign', $contest), ['user_id' => $judge->id, 'weight' => $weight])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->actingAs($judgeA)->putJson($panel.'/'.$first->id, ['score' => 11])->assertJsonValidationErrors('score');
        foreach ([[$judgeA, [8, 8, 10]], [$judgeB, [4, 4, 10]]] as [$judge, $scores]) {
            $this->actingAs($judge);
            foreach ($entries as $index => $entry) {
                $this->putJson($panel.'/'.$entry->id, ['score' => $scores[$index], 'comment' => 'Private'])->assertOk();
            }
        }
        $this->getJson($panel)->assertOk()->assertJsonPath('data.0.rating.comment', 'Private');
        $voter = $this->user();
        $first->votes()->create(['user_id' => $voter->id]);
        $second->votes()->create(['user_id' => $voter->id]);
        $this->getJson($this->url($contest, 'rankings'))->assertOk()->assertJsonMissingPath('data.0.scores')->assertJsonPath('locked', false);
        $this->travelTo($contest->ends_at);
        $this->putJson($panel.'/'.$first->id, ['score' => 10])->assertJsonValidationErrors('score');
        $this->actingAs($admin)->post($settle)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($settle)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([1, 1, 3], [$first->refresh()->rank, $second->refresh()->rank, $third->refresh()->rank]);
        $this->assertSame(7.0, $first->judge_score);
        $this->assertSame(7.9, $first->combined_score);
        $this->assertSame('completed', $contest->refresh()->status);
        $first->votes()->delete();
        $this->getJson($this->url($contest, 'rankings'))->assertOk()->assertJsonPath('locked', true)->assertJsonPath('data.0.public_votes', 1);
        $this->assertSame(1, $first->user->notifications()->where('type', 'contest_entry')->count());
        $this->assertDatabaseHas('admin_config_change_logs', ['action' => 'settle_contest', 'subject_id' => $contest->id]);
    }

    public function test_rank_mode_and_configured_weight_use_judges_placements(): void
    {
        $contest = $this->contest('judging', ['judging_mode' => 'rank', 'judge_weight' => 100]);
        $judge = $this->user();
        $contest->judges()->attach($judge, ['weight' => 1]);
        $first = $this->entry($contest);
        $second = $this->entry($contest);
        $first->scores()->create(['judge_id' => $judge->id, 'score' => 6]);
        $second->scores()->create(['judge_id' => $judge->id, 'score' => 8]);
        $this->getJson($this->url($contest, 'rankings'))->assertOk()
            ->assertJsonPath('data.0.id', $second->id)->assertJsonPath('data.0.judge_score', 10)->assertJsonPath('data.1.judge_score', 0);
    }

    public function test_admin_reviews_notify_and_public_views_hide_unpublished_records(): void
    {
        $contest = $this->contest('submission');
        $entry = $this->entry($contest, 'pending');
        $review = route('admin.events.contests.review', [$contest, $entry]);
        $this->actingAs($entry->user)->post($review, ['status' => 'approved'])->assertRedirect(route('admin.auth.login'));
        $this->getJson($this->url($contest, 'entries'))->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($this->user(['role' => 'admin']))->post($review, ['status' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->getJson($this->url($contest, 'entries'))->assertOk()->assertJsonCount(1, 'data');
        $this->post($review, ['status' => 'rejected'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['approved', 'rejected'], $entry->user->notifications()->where('type', 'contest_entry')->pluck('data')->pluck('message_key')->sort()->values()->all());
        $this->getJson('/api/v1/events/calendar?month='.now()->format('Y-m'))->assertOk()->assertJsonFragment(['slug' => $contest->slug]);
        $contest->event->update(['status' => 'archived']);
        $this->getJson($this->url($contest))->assertNotFound();
        $this->getJson('/api/v1/events/'.$contest->event->slug)->assertNotFound();
    }

    private function contest(string $status, array $overrides = []): Contest
    {
        $event = Event::create([
            'title' => 'Event', 'slug' => 'event-'.Str::uuid(), 'type' => 'online', 'status' => 'published',
            'starts_at' => now()->subDays(2), 'ends_at' => now()->addDays(2),
        ]);

        return $event->contests()->create(array_replace([
            'title' => 'Contest', 'slug' => 'contest-'.Str::uuid(), 'status' => $status, 'starts_at' => now()->subDay(),
            'entry_deadline' => $status === 'submission' ? now()->addHour() : now()->subHour(), 'ends_at' => now()->addDay(),
        ], $overrides));
    }

    private function user(array $overrides = []): User
    {
        return $this->makeUser($overrides + ['status' => 'active']);
    }

    private function makePost(User $author, string $status = 'active'): Post
    {
        return Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => $status, 'content' => 'Work']);
    }

    private function entry(Contest $contest, string $status = 'approved'): ContestEntry
    {
        $author = $this->user();

        return $contest->entries()->create(['post_id' => $this->makePost($author)->id, 'user_id' => $author->id, 'title' => 'Work', 'status' => $status]);
    }

    private function url(Contest $contest, string $suffix = ''): string
    {
        return '/api/v1/contests/'.$contest->slug.($suffix === '' ? '' : '/'.$suffix);
    }
}
