<?php

namespace Tests\Feature\CreatorStudio;

use App\Enums\Post\PostStatus;
use App\Enums\User\UserStatus;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class CreatorAnalyticsTest extends TestCase
{
    use CreatesUsers, DatabaseTransactions;

    private const ENDPOINT = '/api/v1/creator/analytics';

    protected function setUp(): void
    {
        parent::setUp();
        $database = DB::connection()->getDatabaseName();
        $this->assertTrue(app()->environment('testing') && ($database === ':memory:' || preg_match('/(?:^|[_\/-])test(?:ing|s)?(?:[_.\/-]|$)/i', $database) === 1));
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
        $this->travelTo(Carbon::parse('2028-05-15 12:00:00'));
    }

    public function test_complete_equal_ranges_have_scoped_counts_and_true_comparisons(): void
    {
        $creator = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $other = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $post = $this->makePost($creator);
        $foreignPost = $this->makePost($other);
        for ($offset = 0; $offset <= 13; $offset++) {
            $this->markCovered(Carbon::parse('2028-05-14')->subDays($offset)->toDateString());
        }
        foreach ([['2028-05-05', 10, 1], ['2028-05-08', 4, 6], ['2028-05-14', 6, 2], ['2028-05-15', 1000, 1000]] as [$date, $views, $likes]) {
            $this->postStats($post, $date, $views, $likes);
        }
        $this->postStats($foreignPost, '2028-05-14', 5000, 90);
        $this->userStats($creator, '2028-05-05', 10, -2);
        $this->userStats($creator, '2028-05-14', 30, -1);
        $this->userStats($other, '2028-05-14', 5000, 90);
        $this->markCovered('2028-05-15');

        $response = $this->actingAs($creator, 'sanctum')->getJson(self::ENDPOINT.'?days=7')->assertOk()
            ->assertJsonPath('data.from', '2028-05-08')->assertJsonPath('data.to', '2028-05-14')
            ->assertJsonPath('data.comparison.from', '2028-05-01')->assertJsonPath('data.comparison.to', '2028-05-07')
            ->assertJsonPath('data.coverage.status', 'complete')->assertJsonPath('data.coverage.covered_days', 7)
            ->assertJsonPath('data.comparison.comparable', true)->assertJsonPath('data.comparison.coverage.status', 'complete')
            ->assertJsonCount(7, 'data.daily')->assertJsonCount(7, 'data.comparison.daily')
            ->assertJsonPath('data.totals.views', 10)->assertJsonPath('data.totals.engagements', 8)
            ->assertJsonPath('data.totals.profile_views', 30)->assertJsonPath('data.totals.followers_delta', -1)
            ->assertJsonPath('data.comparison.totals.views', 10)->assertJsonPath('data.comparison.totals.engagements', 1)
            ->assertJsonPath('data.totals.engagement_rate', 0.8)->assertJsonPath('data.comparison.totals.engagement_rate', 0.1)
            ->assertJsonPath('data.daily.0.engagement_rate', 1.5)
            ->assertJsonPath('data.funnel.0.value', 40)->assertJsonPath('data.follower_growth.6.net_followers', -1)
            ->assertJsonPath('data.comparison.changes.engagements.absolute', 7)
            ->assertJsonPath('data.comparison.changes.followers_delta.absolute', 1)
            ->assertJsonPath('data.comparison.changes.followers_delta.relative', null)
            ->assertJsonCount(1, 'data.top_posts')->assertJsonPath('data.top_posts.0.id', $post->id)
            ->assertJsonPath('data.top_posts.0.hash_id', $post->hash_id)
            ->assertJsonPath('data.top_posts.0.title', 'Recorded & scoped')
            ->assertJsonPath('data.publication_slots.4.17.views', 10)->assertJsonPath('data.publication_slots.4.17.post_count', 1)
            ->assertJsonPath('data.heatmap.4.17', 10)->assertJsonPath('data.heatmap.0.9', 0);
        $this->assertEqualsWithDelta(0.7, $response->json('data.comparison.changes.engagement_rate.absolute'), 0.000000000001);
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_missing_days_are_distinct_from_covered_zero_and_export_is_scoped(): void
    {
        $creator = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $other = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $post = $this->makePost($creator, '=HYPERLINK("not exported")');
        $this->markCovered('2028-05-08');
        $this->markCovered('2028-05-13');
        $this->postStats($post, '2028-05-13', 2, 3);
        $this->postStats($post, '2028-05-14', 800, 900); // Orphan row; its day never finished aggregation.
        $this->userStats($creator, '2028-05-13', 3, -2);
        $this->userStats($other, '2028-05-13', 5000, 200);

        $this->actingAs($creator, 'sanctum')->getJson(self::ENDPOINT.'?days=7')->assertOk()
            ->assertJsonPath('data.coverage.status', 'partial')->assertJsonPath('data.coverage.covered_days', 2)
            ->assertJsonPath('data.comparison.coverage.status', 'unavailable')
            ->assertJsonPath('data.comparison.comparable', false)->assertJsonPath('data.comparison.changes.views.absolute', null)
            ->assertJsonPath('data.daily.0.covered', true)->assertJsonPath('data.daily.0.views', 0)
            ->assertJsonPath('data.daily.0.engagement_rate', null)->assertJsonPath('data.daily.6.covered', false)
            ->assertJsonPath('data.daily.6.views', 0)->assertJsonPath('data.top_posts.0.views', 2)
            ->assertJsonPath('data.totals.views', 2)->assertJsonPath('data.totals.engagement_rate', 1.5);

        $export = $this->getJson(self::ENDPOINT.'/export?days=7')->assertOk()
            ->assertDownload('creator-analytics.csv')->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('private', $export->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $export->headers->get('Cache-Control'));
        $csv = $export->streamedContent();
        $rows = array_map(fn ($line) => str_getcsv($line, escape: ''), explode("\n", trim($csv)));
        $this->assertSame(['date', 'views', 'likes', 'comments', 'shares', 'profile_views', 'followers_delta', 'posts_count', 'engagements', 'engagement_rate', 'data_status'], $rows[0]);
        $this->assertCount(8, $rows);
        $this->assertSame(['2028-05-08', '0', '0', '0', '0', '0', '0', '0', '0', '', 'recorded'], $rows[1]);
        $this->assertSame(['2028-05-13', '2', '3', '0', '0', '3', '-2', '0', '3', '1.5', 'recorded'], $rows[6]);
        $this->assertSame(['2028-05-14', ...array_fill(0, 9, ''), 'missing'], $rows[7]);
        $this->assertStringNotContainsString('HYPERLINK', $csv);
    }

    public function test_supported_ranges_are_validated_on_both_authenticated_endpoints(): void
    {
        $this->getJson(self::ENDPOINT)->assertUnauthorized();
        $this->getJson(self::ENDPOINT.'/export')->assertUnauthorized();
        $creator = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $this->actingAs($creator, 'sanctum')->getJson(self::ENDPOINT)->assertOk()->assertJsonPath('data.days', 7);
        foreach ([7, 30, 90] as $days) {
            $this->getJson(self::ENDPOINT.'?days='.$days)->assertOk()->assertJsonPath('data.days', $days)
                ->assertJsonCount($days, 'data.daily')->assertJsonCount($days, 'data.comparison.daily');
            $this->getJson(self::ENDPOINT.'/export?days='.$days)->assertOk()->assertDownload('creator-analytics.csv');
        }
        foreach (['days=0', 'days=32', 'days=7.0', 'days=7days', 'days=', 'days%5B%5D=7'] as $query) {
            $this->getJson(self::ENDPOINT.'?'.$query)->assertUnprocessable();
            $this->getJson(self::ENDPOINT.'/export?'.$query)->assertUnprocessable();
        }
    }

    private function makePost(User $user, string $content = 'Recorded &amp; <em>scoped</em>'): Post
    {
        return Post::create([
            'user_id' => $user->id,
            'type' => 'text',
            'status' => PostStatus::ACTIVE,
            'content' => $content,
            'created_at' => '2028-05-01 09:00:00',
            'published_at' => '2028-05-05 17:00:00',
        ]);
    }

    private function postStats(Post $post, string $date, int $views, int $likes): void
    {
        DB::table('post_stats_daily')->insert([
            'post_id' => $post->id, 'date' => $date, 'views' => $views, 'likes' => $likes,
            'unique_key' => hash('sha256', $post->id.':'.$date),
        ]);
    }

    private function userStats(User $user, string $date, int $profileViews, int $followers): void
    {
        DB::table('user_stats_daily')->insert([
            'user_id' => $user->id, 'date' => $date, 'profile_views' => $profileViews, 'followers_delta' => $followers,
        ]);
    }

    private function markCovered(string $date): void
    {
        DB::table('analytics_aggregation_runs')->insert(['date' => $date, 'aggregated_at' => now()]);
    }
}
