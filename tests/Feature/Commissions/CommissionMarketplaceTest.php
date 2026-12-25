<?php

namespace Tests\Feature\Commissions;

use App\Enums\Payment\IntentStatus;
use App\Enums\User\UserRole;
use App\Enums\User\UserType;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\CommissionDispute;
use App\Models\CommissionOffer;
use App\Models\CommissionOrder;
use App\Models\CommissionRequest;
use App\Models\PaymentIntent;
use App\Models\User;
use App\Services\Commissions\CommissionService;
use App\Services\Payment\PaymentService;
use App\Settings\Acquiring\GatewaySettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommissionMarketplaceTest extends TestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private startCommissionTestTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $connectionName = DB::getDefaultConnection();
        $connectionConfig = config('database.connections.'.$connectionName);
        $this->assertIsArray($connectionConfig);
        $this->assertSame('testing', $connectionConfig['database'] ?? null);
        $host = (string) ($connectionConfig['host'] ?? '');
        $resolvedHost = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        $this->assertTrue(filter_var($resolvedHost, FILTER_VALIDATE_IP) !== false);
        $isLoopback = strtolower($resolvedHost) === '::1'
            || (filter_var($resolvedHost, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
                && str_starts_with($resolvedHost, '127.'));
        $this->assertTrue($isLoopback, 'Commission tests may only use a resolved local loopback database host.');
        $this->assertSame('testing', DB::connection($connectionName)->getDatabaseName());
        $this->startCommissionTestTransaction();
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
            'payments.gateways.sandbox.webhook_secret' => 'commission-sandbox-key',
            'payments.gateways.sandbox.outcome' => 'succeeded',
            'payments.gateways.stripe.enabled' => false,
            'payments.gateways.paypal.enabled' => false,
            'creator.commission_fee' => 0.15,
        ]);
        app(GatewaySettings::class)->default_gateway = null;
    }

    public function test_a_creator_can_submit_only_one_offer_and_withdraw_it(): void
    {
        $client = $this->makeUser('offer_client');
        $creator = $this->makeUser('offer_creator');
        $request = $this->makeRequest($client);
        $payload = ['price_cents' => 1000, 'currency' => 'CNY', 'message' => 'I can create a polished illustration.', 'delivery_days' => 5];

        $this->actingAs($creator, 'sanctum')->postJson("/api/commissions/{$request->uuid}/offers", $payload)
            ->assertCreated()->assertJsonPath('data.status', 'pending');
        $offer = CommissionOffer::where('request_id', $request->id)->where('creator_id', $creator->id)->sole();

        $this->postJson("/api/commissions/{$request->uuid}/offers", $payload)->assertUnprocessable();
        $this->postJson("/api/commissions/offers/{$offer->uuid}/withdraw")->assertOk()
            ->assertJsonPath('data.status', 'withdrawn');
        $this->assertSame(1, CommissionOffer::where('request_id', $request->id)->where('creator_id', $creator->id)->count());
    }

    public function test_new_commission_requests_and_offers_reject_foreign_currencies(): void
    {
        $client = $this->makeUser('foreign_request_client');
        $creator = $this->makeUser('foreign_offer_creator');
        $foreignRequestPayload = $this->requestPayload();
        $foreignRequestPayload['title'] = 'Foreign-currency commission request';
        $foreignRequestPayload['currency'] = 'USD';

        $this->actingAs($client, 'sanctum')->postJson('/api/commissions', $foreignRequestPayload)
            ->assertUnprocessable()->assertJsonValidationErrors(['currency']);
        $this->assertDatabaseMissing('commission_requests', [
            'user_id' => $client->id,
            'title' => 'Foreign-currency commission request',
        ]);

        $request = $this->makeRequest($client);
        $foreignOfferPayload = [
            'price_cents' => 1000,
            'currency' => 'USD',
            'message' => 'I can create a polished illustration.',
            'delivery_days' => 5,
        ];
        $this->actingAs($creator, 'sanctum')->postJson("/api/commissions/{$request->uuid}/offers", $foreignOfferPayload)
            ->assertUnprocessable()->assertJsonValidationErrors(['currency']);
        $this->assertSame(0, CommissionOffer::where('request_id', $request->id)->count());
    }

    public function test_accepting_an_offer_confirms_sandbox_escrow_and_creates_one_order(): void
    {
        [$client, $creator, $offer] = $this->offeredCommission('accepted');

        $response = $this->actingAs($client, 'sanctum')->postJson("/api/commissions/offers/{$offer->uuid}/accept")
            ->assertCreated()->assertJsonPath('data.payment_intent.status', 'succeeded')
            ->assertJsonPath('data.order.status', 'escrowed');
        $order = CommissionOrder::where('uuid', $response->json('data.order.uuid'))->sole();

        $this->assertSame(IntentStatus::Succeeded, $order->paymentIntent->status);
        $this->assertSame('0.00', $client->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame('0.00', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame(1, CommissionOrder::where('request_id', $order->request_id)->count());
        $this->assertDatabaseHas('commission_requests', ['id' => $order->request_id, 'status' => 'in_progress']);
    }

    public function test_escrow_release_credits_the_creator_once_and_acceptance_is_idempotent(): void
    {
        [$client, $creator, $offer] = $this->offeredCommission('release');
        $response = $this->actingAs($client, 'sanctum')->postJson("/api/commissions/offers/{$offer->uuid}/accept")->assertCreated();
        $order = CommissionOrder::where('uuid', $response->json('data.order.uuid'))->sole();
        $this->actingAs($creator, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/deliveries", [
            'message' => 'The finished artwork is ready for review.',
            'files' => ['https://example.com/commission/final.png'],
        ])->assertCreated();

        $details = "/api/commissions/{$order->request->uuid}";
        $this->actingAs($creator, 'sanctum')->getJson($details)->assertOk()
            ->assertJsonPath('data.order.status', 'delivered')
            ->assertJsonPath('data.order.is_client', false)
            ->assertJsonPath('data.order.deliveries.0.files.0', 'https://example.com/commission/final.png');
        $this->actingAs($this->makeUser('unrelated_viewer'), 'sanctum')->getJson($details)->assertNotFound();
        $this->actingAs($client, 'sanctum')->getJson($details)->assertOk()
            ->assertJsonPath('data.order.is_client', true)
            ->assertJsonStructure(['data' => ['order' => ['created_at', 'delivered_at', 'auto_release_at']]]);

        $this->actingAs($client, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/accept")->assertOk()
            ->assertJsonPath('data.status', 'released');
        $this->postJson("/api/commissions/orders/{$order->uuid}/accept")->assertOk()
            ->assertJsonPath('data.status', 'released');

        $this->assertSame('8.50', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame(1, $creator->wallet->transactions()->where('metadata->reference_id', $order->uuid)->count());
        $this->assertDatabaseHas('commission_requests', ['id' => $order->request_id, 'status' => 'completed']);
    }

    public function test_only_order_parties_can_submit_delivery_acceptance_or_dispute(): void
    {
        [$client, $creator, $offer] = $this->offeredCommission('authorization');
        $other = $this->makeUser('other_party');
        $response = $this->actingAs($client, 'sanctum')->postJson("/api/commissions/offers/{$offer->uuid}/accept")->assertCreated();
        $order = CommissionOrder::where('uuid', $response->json('data.order.uuid'))->sole();

        $this->actingAs($other, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/disputes", ['reason' => 'I am not part of this order.'])
            ->assertNotFound();
        $this->postJson("/api/commissions/orders/{$order->uuid}/deliveries", ['message' => 'Unauthorized delivery attempt.'])
            ->assertNotFound();
        $this->actingAs($creator, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/accept")->assertNotFound();
        $this->actingAs($client, 'sanctum')->postJson('/api/commissions', $this->requestPayload())->assertCreated();
    }

    public function test_cancelled_or_expired_checkout_reopens_the_request_and_offer(): void
    {
        [$client, , $offer] = $this->offeredCommission('pending_checkout');
        config(['payments.gateways.sandbox.outcome' => 'pending']);
        $response = $this->actingAs($client, 'sanctum')->postJson("/api/commissions/offers/{$offer->uuid}/accept")
            ->assertAccepted()->assertJsonPath('data.payment_intent.status', 'pending');
        $intent = PaymentIntent::where('uuid', $response->json('data.payment_intent.uuid'))->sole();

        $this->postJson('/api/v1/payments/intents/'.$intent->uuid.'/cancel')->assertOk()
            ->assertJsonPath('data.status', 'canceled');
        $this->assertSame('open', $offer->request->fresh()->status);
        $this->assertSame('pending', $offer->fresh()->status);

        config(['payments.gateways.sandbox.outcome' => 'pending']);
        $retry = $this->postJson("/api/commissions/offers/{$offer->uuid}/accept")->assertAccepted();
        $expiredIntent = PaymentIntent::where('uuid', $retry->json('data.payment_intent.uuid'))->sole();
        $expiredIntent->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(1, app(PaymentService::class)->expireIntents());
        $this->assertSame(IntentStatus::Expired, $expiredIntent->refresh()->status);
        $this->assertSame('open', $offer->request->fresh()->status);
        $this->assertSame('pending', $offer->fresh()->status);
    }

    public function test_auto_release_command_releases_due_orders_after_seven_days(): void
    {
        [$client, $creator, $offer] = $this->offeredCommission('automatic');
        $response = $this->actingAs($client, 'sanctum')->postJson("/api/commissions/offers/{$offer->uuid}/accept")->assertCreated();
        $order = CommissionOrder::where('uuid', $response->json('data.order.uuid'))->sole();
        $this->actingAs($creator, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/deliveries", ['message' => 'Delivery completed for automatic release test.'])->assertCreated();
        $order->update(['auto_release_at' => now()->subMinute()]);

        $this->artisan('commission:auto-release')->assertSuccessful()->expectsOutputToContain('Automatically released 1');

        $this->assertSame('released', $order->refresh()->status);
        $this->assertSame('8.50', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame(1, $creator->wallet->transactions()->where('metadata->reference_id', $order->uuid)->count());
    }

    public function test_funded_legacy_foreign_currency_order_can_deliver_and_release_at_its_original_face_value(): void
    {
        [$client, $creator, $order] = $this->legacyForeignOrder('legacy_foreign');
        $this->assertSame(IntentStatus::Succeeded, $order->paymentIntent->status);
        $this->assertSame('USD', $order->paymentIntent->currency);

        $this->actingAs($creator, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/deliveries", [
            'message' => 'The legacy commission is complete and ready for review.',
            'files' => ['https://example.com/commission/legacy-final.png'],
        ])->assertCreated();
        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame(10000, $order->fresh()->amount_cents);

        $this->actingAs($client, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/accept")
            ->assertOk()->assertJsonPath('data.status', 'released')
            ->assertJsonPath('data.amount_cents', 10000)
            ->assertJsonPath('data.request.currency', 'USD');

        $this->assertSame('85.00', $creator->wallet->fresh()->getRawOriginal('balance'));
        $transaction = $creator->wallet->transactions()->where('metadata->reference_id', $order->uuid)->sole();
        $this->assertSame('USD', $transaction->currency);
        $this->assertSame('85.00', $transaction->getRawOriginal('amount'));
        $this->assertSame(1, PaymentIntent::whereKey($order->payment_intent_id)->count());
    }

    public function test_reviews_are_available_after_release_and_unique_per_order(): void
    {
        [$client, $creator, $offer] = $this->offeredCommission('review');
        $response = $this->actingAs($client, 'sanctum')->postJson("/api/commissions/offers/{$offer->uuid}/accept")->assertCreated();
        $order = CommissionOrder::where('uuid', $response->json('data.order.uuid'))->sole();
        $this->actingAs($creator, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/deliveries", ['message' => 'Final files are attached for your approval.'])->assertCreated();
        $this->actingAs($client, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/accept")->assertOk();

        $payload = ['rating' => 5, 'comment' => 'Excellent work and clear communication.'];
        $this->postJson("/api/commissions/orders/{$order->uuid}/reviews", $payload)->assertCreated()
            ->assertJsonPath('data.rating', 5);
        $this->postJson("/api/commissions/orders/{$order->uuid}/reviews", $payload)->assertUnprocessable();

        $this->assertDatabaseCount('commission_reviews', 1);
        $this->assertSame(5.0, app(CommissionService::class)->creatorReviews($creator)['average_rating']);
    }

    public function test_admin_can_resolve_a_dispute_with_partial_release_and_refund(): void
    {
        [$client, $creator, $offer] = $this->offeredCommission('dispute');
        $response = $this->actingAs($client, 'sanctum')->postJson("/api/commissions/offers/{$offer->uuid}/accept")->assertCreated();
        $order = CommissionOrder::where('uuid', $response->json('data.order.uuid'))->sole();
        $disputeResponse = $this->actingAs($client, 'sanctum')->postJson("/api/commissions/orders/{$order->uuid}/disputes", [
            'reason' => 'The final delivery is incomplete and needs a partial refund.',
        ])->assertCreated();
        $dispute = CommissionDispute::where('uuid', $disputeResponse->json('data.uuid'))->sole();
        $admin = $this->makeUser('commission_admin', ['role' => UserRole::ROOT->value]);

        $this->actingAs($admin, 'web')->post(route('admin.commissions.resolve', $dispute->id), [
            'release_amount_cents' => 500,
            'resolution' => 'Release half the agreed gross amount and refund the remainder.',
        ])->assertRedirect();

        $this->assertSame('resolved', $dispute->refresh()->status);
        $this->assertSame('released', $order->refresh()->status);
        $this->assertSame('4.25', $creator->wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame(IntentStatus::PartiallyRefunded, $order->paymentIntent->fresh()->status);
        $this->assertDatabaseHas('admin_config_change_logs', [
            'config_key' => 'commissions',
            'action' => 'dispute_resolved',
            'subject_id' => $order->id,
        ]);
    }

    public function test_anonymous_users_can_browse_but_cannot_create_requests(): void
    {
        $client = $this->makeUser('public_requester');
        $commission = $this->makeRequest($client);

        $this->getJson('/api/commissions')->assertOk()->assertJsonPath('data.0.uuid', $commission->uuid);
        $this->getJson("/api/commissions/{$commission->uuid}")->assertOk()->assertJsonPath('data.status', 'open');
        app('auth')->forgetGuards();
        $this->postJson('/api/commissions', $this->requestPayload())->assertUnauthorized();
    }

    public function test_market_filters_legacy_categories_budget_and_negotiable_deadlines(): void
    {
        $client = $this->makeUser('filter_client');
        $within = $this->makeRequest($client);
        $within->update(['category' => 'Photography', 'budget_min' => 50000, 'budget_max' => 80000, 'deadline' => now()->addDays(4)]);
        $negotiable = $this->makeRequest($client);
        $negotiable->update(['category' => null, 'deadline' => null]);
        $expired = $this->makeRequest($client);
        $expired->update(['category' => '摄影', 'budget_min' => 50000, 'budget_max' => 60000, 'deadline' => now()->subDay()]);
        $unlisted = $this->makeRequest($client);
        $unlisted->update(['category' => '约拍', 'budget_min' => null, 'budget_max' => null, 'deadline' => now()->addDay()]);

        $this->getJson('/api/commissions?category_group=photography&currency=CNY&listed_budget=1&budget_min=50000&budget_max=149999&deadline_days=7&sort=deadline')
            ->assertOk()->assertJsonFragment(['uuid' => $within->uuid, 'category_group' => 'photography'])
            ->assertJsonMissing(['uuid' => $expired->uuid])->assertJsonMissing(['uuid' => $unlisted->uuid]);
        $this->getJson('/api/commissions?category_group=other&negotiable=1')
            ->assertOk()->assertJsonFragment(['uuid' => $negotiable->uuid, 'category_group' => 'other'])
            ->assertJsonMissing(['uuid' => $within->uuid]);
    }

    private function offeredCommission(string $prefix): array
    {
        $client = $this->makeUser($prefix.'_client');
        $creator = $this->makeUser($prefix.'_creator');
        $commission = $this->makeRequest($client);
        $payload = [
            'price_cents' => 1000,
            'currency' => 'CNY',
            'message' => 'I will deliver an original commission with revisions.',
            'delivery_days' => 7,
        ];
        $response = $this->actingAs($creator, 'sanctum')->postJson("/api/commissions/{$commission->uuid}/offers", $payload)->assertCreated();
        $offer = CommissionOffer::where('uuid', $response->json('data.uuid'))->sole();

        return [$client, $creator, $offer];
    }

    private function makeRequest(User $client): CommissionRequest
    {
        $response = $this->actingAs($client, 'sanctum')->postJson('/api/commissions', $this->requestPayload())
            ->assertCreated();

        return CommissionRequest::where('uuid', $response->json('data.uuid'))->sole();
    }

    private function requestPayload(): array
    {
        return [
            'title' => 'Portrait illustration commission',
            'brief' => 'Please create a detailed portrait illustration in a soft editorial style.',
            'reference_media' => ['https://example.com/reference/portrait.png'],
            'budget_min' => 500,
            'budget_max' => 1500,
            'currency' => 'CNY',
            'deadline' => now()->addMonth()->toDateString(),
            'category' => 'Illustration',
        ];
    }

    private function makeUser(string $prefix, array $overrides = [], string $currency = 'CNY'): User
    {
        $suffix = $prefix.'_'.Str::lower(Str::random(8));
        $user = User::create(array_merge([
            'first_name' => 'Commission',
            'last_name' => 'Test',
            'username' => $suffix,
            'email' => $suffix.'@example.com',
            'password' => bcrypt('secret-password'),
            'language' => 'en',
            'type' => UserType::AUTHOR->value,
            'status' => 'active',
            'tips' => [],
        ], $overrides));
        $user->wallet()->create([
            'wallet_number' => 'CM-'.Str::uuid(),
            'balance' => '0.00',
            'currency' => $currency,
        ]);

        return $user;
    }

    private function legacyForeignOrder(string $prefix): array
    {
        $client = $this->makeUser($prefix.'_client', [], 'USD');
        $creator = $this->makeUser($prefix.'_creator', [], 'USD');
        $request = $client->commissionRequests()->create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Legacy USD commission',
            'brief' => 'This pre-CNY commission was already funded in its original currency.',
            'reference_media' => [],
            'currency' => 'USD',
            'status' => 'in_progress',
        ]);
        $offer = $request->offers()->create([
            'uuid' => (string) Str::uuid(),
            'creator_id' => $creator->id,
            'price_cents' => 10000,
            'currency' => 'USD',
            'message' => 'I accepted this legacy commission before new purchases became CNY-only.',
            'delivery_days' => 7,
            'status' => 'accepted',
        ]);
        $intent = PaymentIntent::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $client->id,
            'gateway' => 'legacy_fixture',
            'amount' => 10000,
            'currency' => 'USD',
            'status' => IntentStatus::Succeeded,
            'description' => 'Previously funded legacy commission escrow',
            'metadata' => [],
            'paid_at' => now()->subDay(),
            'expires_at' => now()->addHour(),
        ]);
        $order = CommissionOrder::create([
            'uuid' => (string) Str::uuid(),
            'request_id' => $request->id,
            'offer_id' => $offer->id,
            'client_id' => $client->id,
            'creator_id' => $creator->id,
            'amount_cents' => 10000,
            'platform_fee_cents' => 1500,
            'status' => 'escrowed',
            'payment_intent_id' => $intent->id,
        ]);

        return [$client, $creator, $order->load('paymentIntent')];
    }
}
