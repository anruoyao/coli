<?php

namespace Tests\Feature\Security;

use App\Enums\NotificationType;
use App\Enums\User\PrivacyPermit;
use App\Enums\User\UserStatus;
use App\Models\User;
use App\Notifications\User\Follows\FollowRequestNotification;
use App\Notifications\User\Follows\NewFollowerNotification;
use App\Services\Analytics\CreatorAnalyticsRecorder;
use App\Services\Relations\BlockService;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class FollowMutationTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers;

    private const ENDPOINT = '/api/relations/follow/user';

    protected function setUp(): void
    {
        parent::setUp();

        config(['security.app_key.enabled' => false]);
        Notification::fake();
    }

    public function test_legacy_toggle_returns_the_new_follow_state(): void
    {
        [$follower, $target] = $this->users();
        $this->actingAs($follower);

        $this->postJson(self::ENDPOINT, ['id' => $target->id])->assertOk()
            ->assertJsonPath('data.relationship.follow', ['following' => true, 'requested' => false]);
        Notification::assertSentTo($target, NewFollowerNotification::class);

        $this->postJson(self::ENDPOINT, ['id' => $target->id])->assertOk()
            ->assertJsonPath('data.relationship.follow', ['following' => false, 'requested' => false]);
    }

    public function test_repeating_a_desired_state_does_not_toggle_or_repeat_new_follower_notifications(): void
    {
        [$follower, $target] = $this->users();
        $this->actingAs($follower);

        $payload = ['id' => $target->id, 'follow' => true];
        $this->postJson(self::ENDPOINT, $payload)->assertOk();
        $this->postJson(self::ENDPOINT, $payload)->assertOk()
            ->assertJsonPath('data.relationship.follow', ['following' => true, 'requested' => false]);
        $this->assertSame(1, (int) $target->fresh()->followers_count);
        $this->assertSame(1, (int) $follower->fresh()->following_count);
        Notification::assertSentToTimes($target, NewFollowerNotification::class, 1);

        $payload['follow'] = false;
        $this->postJson(self::ENDPOINT, $payload)->assertOk();
        $this->postJson(self::ENDPOINT, $payload)->assertOk()
            ->assertJsonPath('data.relationship.follow', ['following' => false, 'requested' => false]);
        $this->assertSame(0, (int) $target->fresh()->followers_count);
        $this->assertSame(0, (int) $follower->fresh()->following_count);
    }

    public function test_approval_only_profiles_return_requested_and_allow_cancellation(): void
    {
        [$follower, $target] = $this->users(PrivacyPermit::APPROVED);
        $this->actingAs($follower);

        $payload = ['id' => $target->id, 'follow' => true];
        $this->postJson(self::ENDPOINT, $payload)->assertOk();
        $this->postJson(self::ENDPOINT, $payload)->assertOk()
            ->assertJsonPath('data.relationship.follow', ['following' => false, 'requested' => true]);
        $this->assertSame(0, (int) $target->fresh()->followers_count);
        Notification::assertSentToTimes($target, FollowRequestNotification::class, 1);

        $payload['follow'] = false;
        $this->postJson(self::ENDPOINT, $payload)->assertOk()
            ->assertJsonPath('data.relationship.follow', ['following' => false, 'requested' => false]);
    }

    public function test_desired_follow_cannot_bypass_a_block_or_follow_yourself(): void
    {
        [$follower, $target] = $this->users();
        $this->actingAs($follower);
        (new BlockService($target, $follower))->block();

        $this->postJson(self::ENDPOINT, ['id' => $target->id, 'follow' => true])->assertForbidden();
        $this->postJson(self::ENDPOINT, ['id' => $follower->id, 'follow' => true])->assertForbidden();
        $this->postJson(self::ENDPOINT, ['id' => $target->id, 'follow' => 'invalid'])->assertUnprocessable();
        $this->assertDatabaseMissing('follows', ['follower_id' => $follower->id, 'following_id' => $target->id]);
        Notification::assertNothingSent();
    }

    public function test_analytics_and_delivery_failures_do_not_report_the_follow_as_failed(): void
    {
        [$follower, $target] = $this->users();
        $this->actingAs($follower);
        Exceptions::fake();
        $this->mock(CreatorAnalyticsRecorder::class)->shouldReceive('recordFollow')->once()
            ->andThrow(new RuntimeException('Analytics unavailable'));
        $this->mock(Dispatcher::class)->shouldReceive('send')->once()
            ->andThrow(new RuntimeException('Follow notification unavailable'));

        $this->postJson(self::ENDPOINT, ['id' => $target->id, 'follow' => true])->assertOk()
            ->assertJsonPath('data.relationship.follow', ['following' => true, 'requested' => false]);
        $this->assertSame(1, (int) $target->fresh()->followers_count);
        $this->assertSame(1, (int) $follower->fresh()->following_count);
        Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Analytics unavailable');
        Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Follow notification unavailable');
    }

    /** @return array{User, User} */
    private function users(PrivacyPermit $permit = PrivacyPermit::ALL): array
    {
        $follower = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $target = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $target->permitSettings()->create(['followers' => $permit]);
        $this->attachNotificationSettings($target, NotificationType::PUSH);

        return [$follower, $target];
    }
}
