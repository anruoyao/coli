<?php

namespace Tests\Feature\CreatorEconomy;

use App\Enums\User\UserStatus;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\Gift;
use App\Models\GiftTransaction;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PaymentIntent;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class CreatorStudioEarningsTest extends TestCase
{
    use CreatesUsers;
    use DatabaseTransactions {
        beginDatabaseTransaction as private beginIsolatedTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        $this->assertIsolatedTestingDatabase();
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('testing', DB::connection()->getDatabaseName());
        $this->beginIsolatedTransaction();
    }

    private function assertIsolatedTestingDatabase(): void
    {
        $connection = (array) config('database.connections.'.config('database.default'), []);
        $driver = $connection['driver'] ?? null;
        $host = $connection['host'] ?? null;
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || filled($connection['unix_socket'] ?? null)
            || ($driver === 'sqlite' && is_string($connection['database'] ?? null));

        $this->assertTrue(app()->environment('testing'), 'Creator studio tests require the testing application environment.');
        $this->assertSame('testing', $connection['database'] ?? null, 'Refusing to run against a non-testing database.');
        $this->assertTrue($local, 'Creator studio tests require a local database connection.');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        Http::preventStrayRequests();
        $this->travelTo(Carbon::create(2026, 12, 18, 12));
        config([
            'security.app_key.enabled' => false,
            'logging.log_requests' => false,
            // Deliberately differs from existing credits to verify the report doesn't re-price them.
            'creator.revenue_share' => 0.4,
        ]);
    }

    public function test_report_uses_posted_minor_amounts_and_excludes_unposted_other_currency_and_other_user_entries(): void
    {
        $creator = $this->activeUser();
        $supporter = $this->activeUser();
        $wallet = $this->makeWallet($creator);
        $otherWallet = $this->makeWallet($supporter);
        $gift = $this->makeGift($creator, $supporter);
        $plan = $this->makePlan($creator);
        $membershipIntent = $this->makeIntent($supporter);
        $this->makeMembership($plan, $supporter, ['payment_intent_id' => $membershipIntent->id]);

        $this->postEntry($wallet, 'gift', '4.01', now()->subDays(2), ['reference_id' => $gift->uuid]);
        // An older credit still contributes to the lifetime total, not the 30-day series.
        $this->postEntry($wallet, 'gift', '0.10', now()->subDays(30));
        $this->postEntry($wallet, 'membership', '8.12', now()->subDays(29)->startOfDay(), ['reference_id' => $membershipIntent->uuid]);
        $this->postEntry($wallet, 'gift_refund', '4.01', now(), ['reference_id' => $gift->uuid]);
        $this->postEntry($wallet, 'membership_refund', '2.01', now()->subDay(), ['reference_id' => $membershipIntent->uuid]);
        $this->postEntry($wallet, 'tip', '9000.00', now());
        $this->postEntry($wallet, 'gift', '9000.00', now(), ['currency' => 'EUR']);
        $this->postEntry($wallet, 'membership', '9000.00', now(), ['status' => 'pending']);
        $this->postEntry($wallet, 'gift_refund', '9000.00', now(), ['direction' => 'incoming']);
        $this->postEntry($otherWallet, 'gift', '9000.00', now());

        $this->actingAs($creator, 'sanctum')->getJson('/api/v1/creator/earnings?view=studio')
            ->assertOk()->assertJsonPath('data.wallet_currency', 'USD')->assertJsonCount(30, 'data.daily')
            ->assertJsonPath('data.daily.0.date', '2026-11-19')->assertJsonPath('data.daily.0.membership_minor', 812)
            ->assertJsonPath('data.daily.1.net_minor', 0)->assertJsonPath('data.daily.27.gift_minor', 401)
            ->assertJsonPath('data.daily.28.membership_refund_minor', 201)->assertJsonPath('data.daily.29.net_minor', -401)
            ->assertJsonPath('data.lifetime.gift_minor', 411)->assertJsonPath('data.lifetime.net_minor', 621)
            ->assertJsonCount(5, 'data.recent_entries')
            ->assertJsonPath('data.recent_entries.0.kind', 'refund')->assertJsonPath('data.recent_entries.0.wallet_amount_minor', -401)
            ->assertJsonPath('data.recent_entries.0.gross_amount_minor', null)
            ->assertJsonPath('data.recent_entries.2.wallet_amount_minor', 401)->assertJsonPath('data.recent_entries.2.gross_amount_minor', 501)
            ->assertJsonPath('data.recent_entries.2.supporter', $supporter->username)
            ->assertJsonPath('data.recent_entries.3.gross_amount_minor', 1000)->assertJsonPath('data.recent_entries.3.label', $plan->name);

        $this->getJson('/api/v1/creator/earnings')->assertOk()
            ->assertJsonStructure(['data' => ['month', 'total', 'pending_cents', 'currency', 'revenue_share', 'recent_transactions', 'top_supporters']]);
    }

    public function test_csv_exports_selected_days_and_signed_wallet_amounts_and_escapes_labels(): void
    {
        $creator = $this->activeUser();
        $supporter = $this->activeUser();
        $wallet = $this->makeWallet($creator);
        $gift = $this->makeGift($creator, $supporter);
        $this->postEntry($wallet, 'gift', '4.01', now()->subDays(6)->startOfDay(), ['reference_id' => $gift->uuid]);
        $this->postEntry($wallet, 'gift_refund', '4.01', now(), ['reference_id' => $gift->uuid]);
        $this->postEntry($wallet, 'membership', '8.00', now()->subDays(7)->endOfDay());
        $this->postEntry($wallet, 'gift', '50.00', now()->subDays(30)->endOfDay());

        $this->actingAs($creator, 'sanctum');
        $response = $this->get('/api/v1/creator/earnings/export?view=studio&days=7')
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $lines = explode("\n", trim($response->streamedContent()));
        $this->assertCount(3, $lines);
        $this->assertSame('type,entry,gross_amount_minor,wallet_amount_minor,currency,supporter,label,reference,posted_at', $lines[0]);
        $this->assertStringContainsString('gift,refund,,-401,USD,', $lines[1]);
        $this->assertStringContainsString('gift,credit,501,401,USD,', $lines[2]);
        $this->assertStringContainsString("'=1+1", $lines[2]);

        $csv = $this->get('/api/v1/creator/earnings/export?view=studio&days=30')->assertOk()->streamedContent();
        $this->assertStringContainsString('membership,credit,,800,USD,', $csv);
        $this->assertStringNotContainsString('gift,credit,,5000,USD,', $csv);
        $this->getJson('/api/v1/creator/earnings/export?view=studio&days=31')->assertUnprocessable();
        $legacy = $this->get('/api/v1/creator/earnings/export')->assertOk()->streamedContent();
        $this->assertStringStartsWith('type,amount_cents,creator_amount_cents,currency,supporter,label,created_at', $legacy);
    }

    public function test_report_does_not_default_to_a_currency_when_the_wallet_is_missing(): void
    {
        $this->getJson('/api/v1/creator/earnings?view=studio')->assertUnauthorized();
        $this->actingAs($this->activeUser(), 'sanctum')->getJson('/api/v1/creator/earnings?view=studio')->assertOk()
            ->assertJsonPath('data.wallet_currency', null)->assertJsonPath('data.lifetime', null)
            ->assertJsonCount(0, 'data.daily')->assertJsonCount(0, 'data.recent_entries');
        $this->getJson('/api/v1/creator/earnings/export?view=studio')->assertUnprocessable();
    }

    public function test_subscriber_count_uses_distinct_entitlements_across_all_pages(): void
    {
        $creator = $this->activeUser();
        $member = $this->activeUser();
        $cancelingMember = $this->activeUser();
        $pastMember = $this->activeUser();
        $plan = $this->makePlan($creator);

        $this->makeMembership($plan, $member);
        $this->makeMembership($plan, $member);
        $this->makeMembership($plan, $cancelingMember, ['status' => 'canceled']);
        $this->makeMembership($plan, $pastMember, ['current_period_end' => now()]);
        for ($i = 0; $i < 7; $i++) {
            $this->makeMembership($plan, $pastMember, ['status' => 'expired', 'current_period_end' => now()->subDay()]);
        }
        $this->makeMembership($this->makePlan($this->activeUser()), $pastMember);

        $this->actingAs($creator, 'sanctum')->getJson('/api/v1/creator/subscribers?view=studio')
            ->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11)
            ->assertJsonPath('meta.current_subscribers', 2)->assertJsonPath('meta.has_more', true)
            ->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/v1/creator/subscribers?view=studio&page=2')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('meta.current_subscribers', 2)->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('data.0.subscriber.username', $member->username);
        $this->getJson('/api/v1/creator/subscribers')->assertOk()->assertJsonCount(11, 'data')
            ->assertJsonMissingPath('meta.current_subscribers');
    }

    public function test_plan_editing_preserves_exact_minor_units_limits_and_membership_history(): void
    {
        $creator = $this->activeUser();
        $this->makeWallet($creator, 'CNY');
        $this->actingAs($creator, 'sanctum');
        $payload = ['name' => 'Studio monthly', 'price_cents' => 499, 'interval' => 'month', 'perks' => ['Early access']];

        $this->postJson('/api/v1/creator/plans', $payload + ['currency' => 'EUR'])->assertUnprocessable()
            ->assertJsonValidationErrors('currency');
        $created = $this->postJson('/api/v1/creator/plans', $payload + ['currency' => 'CNY'])->assertCreated()
            ->assertJsonPath('data.price_cents', 499)->assertJsonPath('data.perks.0', 'Early access');
        $plan = MembershipPlan::findOrFail($created->json('data.id'));
        $path = '/api/v1/creator/plans/'.$plan->id;
        $this->patchJson($path, ['currency' => 'CNY', 'price_cents' => 501, 'is_featured' => true])->assertOk()
            ->assertJsonPath('data.price_cents', 501)->assertJsonPath('data.is_featured', true);

        $this->makeMembership($plan, $this->activeUser());
        $this->deleteJson($path)->assertOk();
        $this->assertDatabaseHas('membership_plans', ['id' => $plan->id, 'status' => 'inactive', 'price_cents' => 501]);
        $this->assertDatabaseHas('memberships', ['plan_id' => $plan->id, 'status' => 'active']);

        foreach (['studio-yearly', 'studio-extra'] as $slug) {
            $this->postJson('/api/v1/creator/plans', $payload + ['currency' => 'CNY', 'slug' => $slug])->assertCreated();
        }
        $this->postJson('/api/v1/creator/plans', $payload + ['currency' => 'CNY', 'slug' => 'over-limit'])->assertUnprocessable()
            ->assertJsonValidationErrors('plans');
        $this->getJson('/api/v1/creator/plans')->assertOk()->assertJsonCount(3, 'data');
    }

    private function activeUser(): User
    {
        return $this->makeUser(['status' => UserStatus::ACTIVE]);
    }

    private function makeWallet(User $user, string $currency = 'USD'): Wallet
    {
        return $user->wallet()->create(['wallet_number' => 'CE-'.Str::uuid(), 'balance' => '0.00', 'currency' => $currency]);
    }

    private function postEntry(Wallet $wallet, string $source, string $amount, Carbon $createdAt, array $options = []): void
    {
        // Only direct read-side fixtures: no payment service, gateway or refund APIs are invoked.
        $wallet->transactions()->create([
            'amount' => $amount,
            'transaction_type' => 'payment',
            'status' => $options['status'] ?? 'completed',
            'direction' => $options['direction'] ?? (str_ends_with($source, '_refund') ? 'outgoing' : 'incoming'),
            'commission' => 20,
            'currency' => $options['currency'] ?? 'USD',
            'metadata' => ['source' => $source, 'reference_id' => $options['reference_id'] ?? (string) Str::uuid()],
            'created_at' => $createdAt,
        ]);
    }

    private function makeGift(User $creator, User $supporter): GiftTransaction
    {
        $gift = Gift::create([
            'key' => 'studio-'.Str::lower(Str::random(12)), 'name' => '=1+1', 'icon' => '★',
            'price_cents' => 501, 'currency' => 'USD', 'status' => 'active',
        ]);

        return GiftTransaction::create([
            'uuid' => (string) Str::uuid(), 'from_user_id' => $supporter->id, 'to_user_id' => $creator->id,
            'gift_id' => $gift->id, 'amount_cents' => 501, 'currency' => 'USD', 'status' => 'refunded', 'refunded_at' => now(),
        ]);
    }

    private function makePlan(User $creator): MembershipPlan
    {
        return $creator->membershipPlans()->create([
            'name' => 'Studio supporter', 'slug' => 'studio-supporter', 'price_cents' => 1000,
            'currency' => 'USD', 'interval' => 'month', 'status' => 'active',
        ]);
    }

    private function makeIntent(User $supporter): PaymentIntent
    {
        return PaymentIntent::create([
            'uuid' => (string) Str::uuid(), 'user_id' => $supporter->id, 'gateway' => 'fixture',
            'status' => 'partially_refunded', 'amount' => 1000, 'currency' => 'USD',
            'description' => 'Read-side fixture', 'metadata' => [], 'expires_at' => now()->addHour(),
        ]);
    }

    private function makeMembership(MembershipPlan $plan, User $subscriber, array $attributes = []): Membership
    {
        return Membership::create($attributes + [
            'user_id' => $subscriber->id, 'creator_id' => $plan->user_id, 'plan_id' => $plan->id,
            'status' => 'active', 'started_at' => now()->subWeek(), 'current_period_end' => now()->addWeek(),
        ]);
    }
}
