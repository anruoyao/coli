<?php

namespace Tests\Feature\CreatorEconomy;

use App\Enums\Creator\GiftTransactionStatus;
use App\Enums\Creator\MembershipStatus;
use App\Enums\User\UserType;
use App\Enums\User\UserRole;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\Collection;
use App\Models\Gift;
use App\Models\GiftTransaction;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PaymentIntent;
use App\Models\Post;
use App\Models\User;
use App\Services\CreatorEconomy\CreatorEconomyService;
use App\Settings\Acquiring\GatewaySettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Tests\TestCase;

class CreatorEconomyTest extends TestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private startCreatorEconomyTestTransaction;
    }

    private static int $sequence = 0;

    public function beginDatabaseTransaction(): void
    {
        $this->assertIsolatedTestingDatabase();
        $this->assertSame('testing', DB::connection()->getDatabaseName());
        $this->startCreatorEconomyTestTransaction();
    }

    private function assertIsolatedTestingDatabase(): void
    {
        $connection = (array) config('database.connections.'.config('database.default'), []);
        $driver = $connection['driver'] ?? null;
        $host = $connection['host'] ?? null;
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || filled($connection['unix_socket'] ?? null)
            || ($driver === 'sqlite' && is_string($connection['database'] ?? null));

        $this->assertTrue(app()->environment('testing'), 'Creator economy tests require the testing application environment.');
        $this->assertSame('testing', $connection['database'] ?? null, 'Refusing to run against a non-testing database.');
        $this->assertTrue($local, 'Creator economy tests require a local database connection.');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        Http::preventStrayRequests();
        config([
            'security.app_key.enabled' => false,
            'logging.log_requests' => false,
            'payments.default' => 'sandbox',
            'payments.gateways.sandbox.enabled' => true,
            'payments.gateways.sandbox.webhook_secret' => 'creator-economy-signing-key',
            'payments.gateways.sandbox.outcome' => 'succeeded',
            'payments.gateways.stripe.enabled' => false,
            'payments.gateways.paypal.enabled' => false,
            'creator.revenue_share' => 0.8,
        ]);
        app(GatewaySettings::class)->default_gateway = null;
    }

    public function test_sandbox_subscription_activates_and_supports_cancel_resume_and_expiration(): void
    {
        $creator = $this->makeUser('creator');
        $subscriber = $this->makeUser('subscriber');
        $plan = $this->makePlan($creator, ['price_cents' => 1000]);

        $response = $this->actingAs($subscriber, 'sanctum')->postJson('/api/v1/creators/'.$creator->username.'/subscribe', [
            'plan_id' => $plan->id,
        ])->assertCreated()->assertJsonPath('data.payment_intent.status', 'succeeded')
            ->assertJsonPath('data.membership.status', 'active');
        $membershipId = $response->json('data.membership.id');
        $membership = Membership::findOrFail($membershipId);
        $this->assertSame('8.00', $creator->wallet->fresh()->getRawOriginal('balance'));

        $this->postJson('/api/v1/memberships/'.$membership->id.'/cancel')->assertOk()
            ->assertJsonPath('data.status', 'canceled');
        $this->assertTrue(app(CreatorEconomyService::class)->canViewMembersOnly($subscriber, $creator->id));
        $this->postJson('/api/v1/memberships/'.$membership->id.'/resume')->assertOk()
            ->assertJsonPath('data.status', 'active');

        $membership->update(['current_period_end' => now()->subMinute()]);
        $this->artisan('memberships:expire')->assertSuccessful()->expectsOutputToContain('Expired 1 memberships.');
        $this->assertSame(MembershipStatus::EXPIRED, $membership->refresh()->status);
        $this->assertFalse(app(CreatorEconomyService::class)->canViewMembersOnly($subscriber, $creator->id));
    }

    public function test_user_cannot_subscribe_to_their_own_plan(): void
    {
        $creator = $this->makeUser('self_creator');
        $plan = $this->makePlan($creator);

        $this->actingAs($creator, 'sanctum')->postJson('/api/v1/creators/'.$creator->username.'/subscribe', [
            'plan_id' => $plan->id,
        ])->assertUnprocessable();
        $this->assertSame(0, PaymentIntent::where('user_id', $creator->id)->count());
        $this->assertDatabaseCount('memberships', 0);
    }

    public function test_pending_subscription_returns_202_without_creating_membership(): void
    {
        config(['payments.gateways.sandbox.outcome' => 'pending']);
        $creator = $this->makeUser('pending_creator');
        $subscriber = $this->makeUser('pending_subscriber');
        $plan = $this->makePlan($creator);

        $url = '/api/v1/creators/'.$creator->username.'/subscribe';
        $response = $this->actingAs($subscriber, 'sanctum')->postJson($url, ['plan_id' => $plan->id])
            ->assertAccepted()->assertJsonPath('data.payment_intent.status', 'pending')
            ->assertJsonPath('data.payment_intent.currency', 'CNY')
            ->assertJsonPath('data.membership', null);
        $this->postJson($url, ['plan_id' => $plan->id])->assertAccepted()
            ->assertJsonPath('data.payment_intent.uuid', $response->json('data.payment_intent.uuid'));
        $this->assertSame(1, PaymentIntent::where('user_id', $subscriber->id)->count());

        $this->assertSame(0, Membership::where('user_id', $subscriber->id)->count());
        $this->assertSame('0.00', $creator->wallet->fresh()->getRawOriginal('balance'));
    }

    public function test_stripe_checkout_uses_cny_and_only_a_bound_paid_session_grants_membership_and_gift(): void
    {
        config([
            'payments.default' => 'stripe', 'payments.gateways.stripe.enabled' => true,
            'payments.gateways.stripe.secret_key' => 'sk_test_local', 'payments.gateways.stripe.webhook_secret' => 'whsec_local',
        ]);
        $stripeRequests = [];
        $stripe = \Mockery::mock(ClientInterface::class);
        $stripe->shouldReceive('request')->twice()->andReturnUsing(function ($method, $url, $headers, $params) use (&$stripeRequests) {
            $stripeRequests[] = [$method, $url, $headers, $params];
            $uuid = $params['client_reference_id'];
            return [json_encode([
                'object' => 'checkout.session', 'id' => 'cs_'.$uuid, 'url' => 'https://checkout.stripe.com/c/pay/cs_'.$uuid,
                'currency' => 'cny', 'amount_total' => $params['line_items'][0]['price_data']['unit_amount'],
                'expires_at' => $params['expires_at'],
            ], JSON_THROW_ON_ERROR), 200, []];
        });
        ApiRequestor::setHttpClient($stripe);
        try {
            $creator = $this->makeUser('stripe_creator');
            $supporter = $this->makeUser('stripe_supporter');
            $plan = $this->makePlan($creator);
            $post = $this->makePost($creator);
            $gift = $this->makeGift();
            $this->actingAs($supporter, 'sanctum');
            $this->getJson('/api/v1/gifts')->assertOk()->assertJsonMissing(['id' => $gift->id]);
            $gift->update(['price_cents' => 500]);

            $membership = $this->postJson('/api/v1/creators/'.$creator->username.'/subscribe', ['plan_id' => $plan->id])
                ->assertAccepted()->assertJsonPath('data.membership', null)->assertJsonPath('data.payment_intent.status', 'pending');
            $giftPayment = $this->postJson('/api/v1/posts/'.$post->id.'/gifts', [
                'gift_id' => $gift->id, 'idempotency_key' => (string) Str::uuid(),
            ])->assertCreated()->assertJsonPath('data.status', 'pending');

            foreach ($stripeRequests as [$method, $url, $headers, $params]) {
                $this->assertSame('post', $method);
                $this->assertSame('https://api.stripe.com/v1/checkout/sessions', $url);
                $this->assertSame('payment', $params['mode']);
                $this->assertSame('false', $params['adaptive_pricing']['enabled']);
                $this->assertSame(['card'], $params['payment_method_types']);
                $this->assertSame('cny', $params['line_items'][0]['price_data']['currency']);
                $uuid = $params['client_reference_id'];
                $this->assertSame($uuid, $params['metadata']['intent_uuid']);
                $this->assertSame($uuid, $params['payment_intent_data']['metadata']['intent_uuid']);
                $this->assertContains('idempotency-key: payment-intent-'.$uuid, array_map('strtolower', $headers));
                $this->assertStringEndsWith('/support/checkout?intent='.$uuid, $params['success_url']);
                $this->assertSame($params['success_url'].'&cancel=1', $params['cancel_url']);
            }

            foreach ([[$membership, 1000], [$giftPayment, 500]] as [$response, $amount]) {
                $uuid = $response->json('data.payment_intent.uuid');
                $response->assertJsonPath('data.payment_intent.checkout_url', 'https://checkout.stripe.com/c/pay/cs_'.$uuid);
                $this->getJson('/api/v1/payments/intents/'.$uuid)->assertOk()->assertJsonPath('data.status', 'pending');
                $event = [
                    'object' => 'checkout.session', 'id' => 'cs_'.$uuid,
                    'currency' => 'cny', 'amount_total' => $amount, 'metadata' => ['intent_uuid' => $uuid],
                ];
                $this->stripeWebhook('checkout.session.completed', $event + ['payment_status' => 'unpaid'])
                    ->assertOk()->assertJsonPath('data.event_status', 'ignored');
                $this->stripeWebhook('payment_intent.payment_failed', [
                    'object' => 'payment_intent', 'id' => 'pi_'.$uuid, 'currency' => 'cny', 'amount' => $amount,
                    'metadata' => ['intent_uuid' => $uuid],
                ])->assertOk()->assertJsonPath('data.event_status', 'ignored');
                $this->stripeWebhook('checkout.session.completed', array_replace($event, ['id' => 'cs_wrong', 'payment_status' => 'paid']))
                    ->assertOk()->assertJsonPath('data.event_status', 'rejected');
                $this->getJson('/api/v1/payments/intents/'.$uuid)->assertOk()->assertJsonPath('data.status', 'pending');
                $paid = $event + ['payment_status' => 'paid'];
                $this->stripeWebhook('checkout.session.completed', $paid)->assertOk()->assertJsonPath('data.event_status', 'processed');
                $this->stripeWebhook('checkout.session.completed', $paid)->assertOk()->assertJsonPath('data.event_status', 'ignored');
                $this->getJson('/api/v1/payments/intents/'.$uuid)->assertOk()->assertJsonPath('data.status', 'succeeded')
                    ->assertJsonPath('data.checkout_url', null);
            }
            $this->assertSame(1, Membership::where('user_id', $supporter->id)->where('status', 'active')->count());
            $this->assertSame(GiftTransactionStatus::SUCCEEDED, GiftTransaction::where('from_user_id', $supporter->id)->sole()->status);
            $this->assertSame('12.00', $creator->wallet->fresh()->getRawOriginal('balance'));
            $this->assertCount(2, $creator->wallet->transactions()->get());
        } finally {
            ApiRequestor::setHttpClient(CurlClient::instance());
        }
    }

    public function test_canceling_a_gift_checkout_closes_its_pending_gift(): void
    {
        config(['payments.gateways.sandbox.outcome' => 'pending']);
        $creator = $this->makeUser('cancel_gift_creator');
        $supporter = $this->makeUser('cancel_gift_supporter');
        $post = $this->makePost($creator);
        $response = $this->actingAs($supporter, 'sanctum')->postJson('/api/v1/posts/'.$post->id.'/gifts', [
            'gift_id' => $this->makeGift()->id,
        ])->assertCreated()->assertJsonPath('data.status', 'pending');

        $this->postJson('/api/v1/payments/intents/'.$response->json('data.payment_intent.uuid').'/cancel')
            ->assertOk()->assertJsonPath('data.status', 'canceled');
        $this->assertSame(GiftTransactionStatus::FAILED, GiftTransaction::where('uuid', $response->json('data.uuid'))->sole()->status);
        $this->assertSame('0.00', $creator->wallet->fresh()->getRawOriginal('balance'));
    }

    private function stripeWebhook(string $type, array $object): TestResponse
    {
        $body = json_encode(['id' => 'evt_'.Str::random(24), 'type' => $type, 'object' => 'event', 'data' => ['object' => $object]], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'whsec_local');

        return $this->call('POST', '/webhooks/payments/stripe', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], content: $body);
    }

    public function test_gift_is_credited_once_at_configured_revenue_share(): void
    {
        $creator = $this->makeUser('gift_creator');
        $sender = $this->makeUser('gift_sender');
        $post = $this->makePost($creator);
        $gift = $this->makeGift();

        $response = $this->actingAs($sender, 'sanctum')->postJson('/api/v1/posts/'.$post->id.'/gifts', [
            'gift_id' => $gift->id,
            'message' => 'Thank you',
        ])->assertCreated()->assertJsonPath('data.status', 'succeeded')
            ->assertJsonPath('data.payment_intent.status', 'succeeded')
            ->assertJsonPath('data.payment_intent.currency', 'CNY')
            ->assertJsonPath('data.payment_intent.checkout_url', null);
        $uuid = $response->json('data.uuid');
        $transaction = GiftTransaction::where('uuid', $uuid)->sole();
        $this->assertSame('0.80', $creator->wallet->fresh()->getRawOriginal('balance'));

        $intent = $transaction->paymentIntent;
        app(CreatorEconomyService::class)->settlePaidIntent($intent);
        app(CreatorEconomyService::class)->settlePaidIntent($intent);

        $this->assertSame(1, $creator->wallet->transactions()->where('metadata->reference_id', $uuid)->count());
        $this->assertSame('0.80', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame(GiftTransactionStatus::SUCCEEDED, $transaction->refresh()->status);
    }

    public function test_gift_request_idempotency_returns_the_original_purchase_and_rejects_key_reuse(): void
    {
        $creator = $this->makeUser('idempotent_creator');
        $sender = $this->makeUser('idempotent_sender');
        $post = $this->makePost($creator);
        $gift = $this->makeGift();
        $key = (string) Str::uuid();
        $payload = ['gift_id' => $gift->id, 'message' => 'One gift', 'idempotency_key' => $key];
        $url = '/api/v1/posts/'.$post->id.'/gifts';

        $first = $this->actingAs($sender, 'sanctum')->postJson($url, $payload)->assertCreated();
        $second = $this->postJson($url, $payload)->assertCreated();

        $this->assertSame($first->json('data.uuid'), $second->json('data.uuid'));
        $this->assertSame($first->json('data.payment_intent.uuid'), $second->json('data.payment_intent.uuid'));
        $this->assertSame(1, GiftTransaction::where('from_user_id', $sender->id)->where('idempotency_key', $key)->count());
        $this->postJson($url, array_replace($payload, ['message' => 'Different gift']))->assertUnprocessable()
            ->assertJsonValidationErrors('idempotency_key');
    }

    public function test_revenue_share_rounds_minor_units_and_creator_dashboard_aggregates_income(): void
    {
        $creator = $this->makeUser('dashboard_creator');
        $subscriber = $this->makeUser('dashboard_subscriber');
        $giftSender = $this->makeUser('dashboard_gift_sender');
        $plan = $this->makePlan($creator, ['price_cents' => 1000]);
        $service = app(CreatorEconomyService::class);
        $this->assertSame(266, $service->creatorAmount(333));

        $this->actingAs($subscriber, 'sanctum')->postJson('/api/v1/creators/'.$creator->username.'/subscribe', ['plan_id' => $plan->id])->assertCreated();
        $post = $this->makePost($creator);
        $gift = $this->makeGift();
        $this->actingAs($giftSender, 'sanctum')->postJson('/api/v1/posts/'.$post->id.'/gifts', ['gift_id' => $gift->id])->assertCreated();

        $this->actingAs($creator, 'sanctum')->getJson('/api/v1/creator/earnings')->assertOk()
            ->assertJsonPath('data.month.income_cents', 880)
            ->assertJsonPath('data.month.subscription_cents', 800)
            ->assertJsonPath('data.month.gift_cents', 80)
            ->assertJsonPath('data.total.income_cents', 880)
            ->assertJsonPath('data.currency', 'CNY')
            ->assertJsonCount(2, 'data.recent_transactions')
            ->assertJsonCount(2, 'data.top_supporters');
        $this->actingAs($creator, 'sanctum')->get('/api/v1/creator/earnings/export')->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }


    public function test_admin_can_refund_a_gift_and_reverse_the_creator_credit(): void
    {
        $creator = $this->makeUser('refund_creator');
        $sender = $this->makeUser('refund_sender');
        $post = $this->makePost($creator);
        $gift = $this->makeGift();
        $response = $this->actingAs($sender, 'sanctum')->postJson('/api/v1/posts/'.$post->id.'/gifts', ['gift_id' => $gift->id])
            ->assertCreated();
        $transaction = GiftTransaction::where('uuid', $response->json('data.uuid'))->sole();
        $subscriber = $this->makeUser('refund_subscriber');
        $plan = $this->makePlan($creator, ['price_cents' => 1000]);
        $membershipResponse = $this->actingAs($subscriber, 'sanctum')->postJson('/api/v1/creators/'.$creator->username.'/subscribe', ['plan_id' => $plan->id])->assertCreated();
        $membership = Membership::findOrFail($membershipResponse->json('data.membership.id'));
        $this->assertSame('8.80', $creator->wallet->fresh()->getRawOriginal('balance'));

        $admin = $this->makeUser('finance_admin', ['role' => UserRole::ROOT->value]);
        $this->actingAs($admin, 'web')->get(route('admin.creator-economy.index', ['tab' => 'gifts']))
            ->assertOk()->assertSee($transaction->uuid);
        $this->patch(route('admin.creator-economy.gifts.flag', $transaction), ['reason' => 'Review requested'])->assertRedirect();
        $this->assertDatabaseHas('gift_transactions', ['id' => $transaction->id, 'is_flagged' => true, 'flag_reason' => 'Review requested']);
        $this->post(route('admin.creator-economy.gifts.refund', $transaction))->assertRedirect();
        $this->post(route('admin.creator-economy.memberships.refund', $membership))->assertRedirect();

        $this->assertSame(GiftTransactionStatus::REFUNDED, $transaction->refresh()->status);
        $this->assertSame(MembershipStatus::CANCELED, $membership->refresh()->status);
        $this->assertSame('0.00', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame('0.00', $sender->wallet->fresh()->getRawOriginal('balance'));
        $this->assertDatabaseHas('admin_config_change_logs', [
            'admin_id' => $admin->id,
            'config_key' => 'creator_economy',
            'action' => 'gift_refund_requested',
            'subject_id' => $transaction->id,
        ]);
        $this->assertDatabaseHas('admin_config_change_logs', [
            'admin_id' => $admin->id,
            'config_key' => 'creator_economy',
            'action' => 'membership_refund_requested',
            'subject_id' => $membership->id,
        ]);
    }

    public function test_members_only_collection_visibility_requires_an_active_membership(): void
    {
        $creator = $this->makeUser('collection_creator');
        $viewer = $this->makeUser('collection_viewer');
        $post = $this->makePost($creator);
        $collection = new Collection([
            'title' => 'Member collection '.Str::random(8),
            'description' => 'Members only',
            'visibility' => 'members_only',
            'status' => 'published',
        ]);
        $collection->user_id = $creator->id;
        $collection->save();
        $collection->posts()->attach($post->id, ['position' => 0]);

        $this->getJson('/api/v1/collections/'.$collection->slug)->assertNotFound();
        Membership::create([
            'user_id' => $viewer->id,
            'creator_id' => $creator->id,
            'plan_id' => $this->makePlan($creator)->id,
            'status' => MembershipStatus::ACTIVE,
            'started_at' => now()->subDay(),
            'current_period_end' => now()->addMonth(),
        ]);
        $this->actingAs($viewer, 'sanctum')->getJson('/api/v1/collections/'.$collection->slug)->assertOk()
            ->assertJsonPath('data.visibility', 'members_only');
    }

    private function makeUser(string $prefix, array $overrides = []): User
    {
        $suffix = $prefix.'_'.(++self::$sequence).'_'.Str::lower(Str::random(5));
        $user = User::create([
            'first_name' => 'Creator',
            'last_name' => 'Economy',
            'username' => $suffix,
            'email' => $suffix.'@example.com',
            'password' => bcrypt('secret-password'),
            'language' => 'zh',
            'type' => UserType::AUTHOR->value,
            'status' => 'active',
            'tips' => [],
        ] + $overrides);
        $user->wallet()->create([
            'wallet_number' => 'CE-'.Str::uuid(),
            'balance' => '0.00',
            'currency' => 'CNY',
        ]);

        return $user;
    }

    private function makePlan(User $creator, array $overrides = []): MembershipPlan
    {
        return $creator->membershipPlans()->create(array_merge([
            'name' => 'Supporter',
            'slug' => 'supporter-'.Str::lower(Str::random(6)),
            'description' => 'Monthly support',
            'price_cents' => 1000,
            'currency' => 'CNY',
            'interval' => 'month',
            'perks' => ['Members-only collections'],
            'status' => 'active',
            'is_featured' => false,
        ], $overrides));
    }

    private function makePost(User $creator): Post
    {
        return Post::create([
            'user_id' => $creator->id,
            'title' => 'Creator economy post',
            'content' => 'Post for a gift test.',
            'status' => 'active',
            'type' => 'text',
            'text_language' => 'en',
        ]);
    }

    private function makeGift(): Gift
    {
        return Gift::create([
            'key' => 'test-cny-'.Str::lower(Str::random(12)),
            'name' => 'CNY test gift',
            'icon' => '★',
            'price_cents' => 100,
            'currency' => 'CNY',
            'status' => 'active',
        ]);
    }
}
