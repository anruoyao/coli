<?php

namespace Tests\Feature\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\Payment\IntentStatus;
use App\Enums\Payment\RefundStatus;
use App\Enums\User\UserStatus;
use App\Enums\User\UserRole;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\PaymentIntent;
use App\Models\User;
use App\Services\Payment\Drivers\SandboxGateway;
use App\Services\Payment\DTO\GatewayCapabilities;
use App\Services\Payment\DTO\RefundResult;
use App\Services\Payment\DTO\WebhookEvent;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\PaymentOperationException;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\PaymentService;
use App\Settings\Acquiring\GatewaySettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use CreatesUsers;
    use DatabaseTransactions {
        beginDatabaseTransaction as private startPaymentTestTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        $this->assertIsolatedTestingDatabase();
        $this->assertSame('testing', DB::connection()->getDatabaseName());
        $this->startPaymentTestTransaction();
    }

    private function assertIsolatedTestingDatabase(): void
    {
        $connection = (array) config('database.connections.'.config('database.default'), []);
        $driver = $connection['driver'] ?? null;
        $host = $connection['host'] ?? null;
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || filled($connection['unix_socket'] ?? null)
            || ($driver === 'sqlite' && is_string($connection['database'] ?? null));

        $this->assertTrue(app()->environment('testing'), 'Payment feature tests require the testing application environment.');
        $this->assertSame('testing', $connection['database'] ?? null, 'Refusing to run against a non-testing database.');
        $this->assertTrue($local, 'Payment feature tests require a local database connection.');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        Http::preventStrayRequests();
        config([
            'security.app_key.enabled' => false,
            'logging.log_requests' => false,
            'wallet.deposit.min_amount' => 1,
            'wallet.deposit.max_amount' => 100,
            'payments.default' => 'sandbox',
            'payments.gateways.sandbox.enabled' => true,
            'payments.gateways.sandbox.webhook_secret' => 'test-payment-signing-key',
            'payments.gateways.sandbox.outcome' => 'succeeded',
            'payments.gateways.stripe.enabled' => false,
            'payments.gateways.paypal.enabled' => false,
        ]);
        app(GatewaySettings::class)->default_gateway = null;
    }

    public function test_create_show_cancel_and_list_methods(): void
    {
        $this->getJson('/api/v1/payments/methods')->assertUnauthorized();
        $user = $this->customer();
        $intent = $this->createIntent($user);
        $url = '/api/v1/payments/intents/'.$intent->uuid;
        $this->assertSame($user->id, $intent->user_id);
        $this->assertSame('0.00', $user->wallet()->first()->getRawOriginal('balance'));
        $this->getJson('/api/v1/payments/methods')->assertOk()->assertJsonPath('data.0.gateway', 'sandbox')
            ->assertJsonPath('data.0.default', true);
        $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'pending');
        $this->actingAs($this->customer(), 'sanctum')->getJson($url)->assertNotFound();
        $this->postJson($url.'/cancel')->assertNotFound();
        $this->actingAs($user, 'sanctum')->postJson($url.'/cancel')->assertOk()->assertJsonPath('data.status', 'canceled');
        $this->postJson($url.'/cancel')->assertOk()->assertJsonPath('data.status', 'canceled');
        $this->webhook($intent)->assertOk()->assertJsonPath('data.event_status', 'rejected');
        $this->assertSame('0.00', $user->wallet()->first()->getRawOriginal('balance'));
    }

    public function test_signed_webhook_credits_once_across_replays_and_distinct_events(): void
    {
        $user = $this->customer();
        $intent = $this->createIntent($user);
        $eventId = (string) Str::uuid();
        $this->webhook($intent, ['id' => $eventId])->assertOk()->assertJsonPath('data.event_status', 'processed');
        $this->webhook($intent, ['id' => $eventId])->assertOk()->assertJsonPath('data.event_status', 'processed');
        $this->webhook($intent)->assertOk()->assertJsonPath('data.event_status', 'ignored');
        app(PaymentService::class)->creditWallet($intent);

        $wallet = $user->wallet()->first();
        $this->assertSame('12.50', $wallet->getRawOriginal('balance'));
        $this->assertSame($intent->uuid, $wallet->transactions()->sole()->metadata['reference_id']);
        $this->assertSame(2, $intent->webhookEvents()->count());
        $this->assertSame(IntentStatus::Succeeded, $intent->refresh()->status);
        $this->assertNotNull($intent->paid_at);
    }

    public function test_early_webhook_keeps_a_record_and_can_be_retried(): void
    {
        $intent = $this->createIntent($this->customer());
        $reference = $intent->reference;
        $eventId = (string) Str::uuid();
        $intent->update(['reference' => null, 'status' => IntentStatus::Creating]);
        $this->webhook($intent, ['id' => $eventId, 'reference' => $reference])->assertServiceUnavailable();
        $this->assertDatabaseHas('payment_webhook_events', ['event_id' => $eventId, 'status' => 'received']);
        $intent->update(['reference' => $reference, 'status' => IntentStatus::Pending]);
        $this->webhook($intent, ['id' => $eventId])->assertOk()->assertJsonPath('data.event_status', 'processed');
        $this->assertSame(1, $intent->webhookEvents()->count());
        $this->assertSame(IntentStatus::Succeeded, $intent->refresh()->status);
    }

    public function test_invalid_signature_and_mismatched_amount_or_currency_never_credit(): void
    {
        $user = $this->customer();
        $intent = $this->createIntent($user);
        $this->webhook($intent, signature: 'wrong')->assertBadRequest();
        $this->assertSame(0, $intent->webhookEvents()->count());
        $this->webhook($intent, ['amount' => 1251])->assertOk()->assertJsonPath('data.event_status', 'rejected');
        $this->webhook($intent, ['currency' => 'EUR'])->assertOk()->assertJsonPath('data.event_status', 'rejected');
        $this->assertSame(2, $intent->webhookEvents()->where('status', 'rejected')->count());
        $this->assertSame(IntentStatus::Pending, $intent->refresh()->status);
        $this->assertSame('0.00', $user->wallet()->first()->getRawOriginal('balance'));
    }

    public function test_partial_and_full_refunds_with_idempotency(): void
    {
        $user = $this->customer();
        $intent = $this->createIntent($user);
        $this->webhook($intent)->assertOk();
        $payments = app(PaymentService::class);
        $operation = (string) Str::uuid();
        $refund = $payments->refund($intent, 400, 'Partial refund', $operation);
        $this->assertSame(RefundStatus::Succeeded, $refund->status);
        $this->assertSame($refund->id, $payments->refund($intent, 400, 'Partial refund', $operation)->id);
        $this->assertSame(IntentStatus::PartiallyRefunded, $intent->refresh()->status);
        $this->assertSame('8.50', $user->wallet()->first()->getRawOriginal('balance'));
        $this->assertSame(850, $payments->refund($intent)->amount);
        $this->assertSame(IntentStatus::Refunded, $intent->refresh()->status);
        $this->assertSame('0.00', $user->wallet()->first()->getRawOriginal('balance'));
        $this->assertSame(2, $intent->refunds()->count());
    }

    public function test_failed_refund_webhook_releases_the_wallet_reservation_once(): void
    {
        $user = $this->customer();
        $intent = $this->createIntent($user);
        $this->webhook($intent)->assertOk();
        $driver = \Mockery::mock(PaymentGateway::class);
        $driver->shouldReceive('capabilities')->andReturn(new GatewayCapabilities(['CNY'], true, true));
        $driver->shouldReceive('refund')->with($intent->reference, 400, 'Pending refund')->once()
            ->andReturn(new RefundResult('refund-fixture', 400, 'CNY', RefundStatus::Pending));
        app(GatewayManager::class)->extend('sandbox', fn () => $driver);
        $payments = app(PaymentService::class);
        $refund = $payments->refund($intent, 400, 'Pending refund');
        $wallet = $user->wallet()->first();
        $this->assertSame(RefundStatus::Pending, $refund->status);
        $this->assertSame('8.50', $wallet->getRawOriginal('balance'));

        $failed = new RefundResult('refund-fixture', 400, 'CNY', RefundStatus::Failed);
        foreach (['refund-event-1', 'refund-event-2'] as $id) {
            $event = new WebhookEvent($id, 'refund.failed', [], $intent->reference, refund: $failed);
            $this->assertSame('processed', $payments->confirmByWebhook('sandbox', $event)->status);
        }
        $this->assertSame(RefundStatus::Failed, $refund->refresh()->status);
        $this->assertSame('12.50', $wallet->refresh()->getRawOriginal('balance'));
        $this->assertSame(3, $wallet->transactions()->count());
    }

    public function test_refund_rejects_excess_amount_and_insufficient_wallet_balance(): void
    {
        $user = $this->customer();
        $intent = $this->createIntent($user);
        $this->webhook($intent)->assertOk();
        $payments = app(PaymentService::class);
        try {
            $payments->refund($intent, 1251);
            $this->fail('An excessive refund was accepted.');
        } catch (PaymentOperationException $e) {
            $this->assertStringContainsString('remaining payment amount', $e->getMessage());
        }
        $user->wallet()->update(['balance' => '5.00']);
        try {
            $payments->refund($intent, 501);
            $this->fail('A refund with insufficient balance was accepted.');
        } catch (PaymentOperationException $e) {
            $this->assertStringContainsString('Wallet balance', $e->getMessage());
        }
        $this->assertSame('5.00', $user->wallet()->first()->getRawOriginal('balance'));
        $this->assertSame(0, $intent->refunds()->count());
    }

    public function test_unknown_and_unconfigured_gateways(): void
    {
        $this->actingAs($this->customer(), 'sanctum');
        $body = ['amount' => 1250, 'currency' => 'CNY'];
        $this->postJson('/api/v1/payments/intents', $body + ['gateway' => 'unknown'])
            ->assertBadRequest()->assertJsonPath('status', 'error');
        foreach (['alipay', 'wechat'] as $gateway) {
            $this->postJson('/api/v1/payments/intents', $body + ['gateway' => $gateway])
                ->assertServiceUnavailable()->assertJsonPath('message', "Payment gateway {$gateway} is not configured.");
        }
        $this->expectException(GatewayNotConfiguredException::class);
        app(GatewayManager::class)->driver('wechat')->retrieve('missing');
    }

    public function test_reconciliation_reports_differences_and_command_expires_pending_intents(): void
    {
        $intent = $this->createIntent($this->customer());
        $this->assertContains([$intent->uuid, 'sandbox', 'pending', 'succeeded', 'Status differs'],
            iterator_to_array(app(PaymentService::class)->reconcile()));
        $this->artisan('payments:reconcile', ['--days' => 7])->expectsOutputToContain($intent->uuid)->assertSuccessful();
        $this->assertSame(IntentStatus::Pending, $intent->refresh()->status);
        $intent->update(['expires_at' => now()->subMinute()]);
        $this->artisan('payments:expire-intents')->assertSuccessful();
        $this->assertSame(IntentStatus::Expired, $intent->refresh()->status);
    }

    public function test_sandbox_pending_and_failed_outcomes_and_runtime_registration(): void
    {
        config(['payments.gateways.sandbox.outcome' => 'failed']);
        $failed = $this->createIntent($this->customer(), 'failed');
        $this->assertSame(IntentStatus::Failed, $failed->status);
        config(['payments.gateways.sandbox.outcome' => 'pending']);
        $intent = $this->createIntent($this->customer());
        $this->assertSame(IntentStatus::Pending, app(GatewayManager::class)->driver()->retrieve($intent->reference)->status);
        app(GatewayManager::class)->extend('test_runtime_gateway', fn ($app) => $app->make(SandboxGateway::class));
        $this->getJson('/api/v1/payments/methods')->assertJsonPath('data.1.gateway', 'test_runtime_gateway');
    }

    public function test_admin_lists_intents_and_confirms_refund_with_an_audit_trail(): void
    {
        $this->withoutVite();
        $intent = $this->createIntent($this->customer());
        $this->webhook($intent)->assertOk();
        $admin = $this->makeUser(['status' => UserStatus::ACTIVE, 'role' => UserRole::ROOT]);
        $this->actingAs($admin, 'web');
        $this->get(route('admin.payments.intents', ['gateway' => 'sandbox', 'status' => 'succeeded', 'min_amount' => 1250]))
            ->assertOk()->assertSee($intent->uuid);
        $this->get(route('admin.payments.intents', ['max_amount' => 1249]))->assertOk()->assertDontSee($intent->uuid);
        $this->get(route('admin.payments.gateways'))->assertOk()->assertSee('未配置');
        $this->post(route('admin.payments.gateways.default'), ['gateway' => 'sandbox'])->assertRedirect();
        $this->assertSame('sandbox', app(GatewayManager::class)->defaultName());
        $show = route('admin.payments.intents.show', $intent->uuid);
        $this->get($show)->assertOk()->assertSee('payment.succeeded');
        $response = $this->post(route('admin.payments.refunds.confirm', $intent->uuid), ['amount' => 400, 'reason' => 'Test refund'])
            ->assertOk()->assertSee('确认退款');
        $this->assertSame(0, $intent->refunds()->count());
        $token = $response->viewData('token');
        $this->post(route('admin.payments.refunds.store', $intent->uuid), ['token' => $token])->assertRedirect($show);
        $this->post(route('admin.payments.refunds.store', $intent->uuid), ['token' => $token])->assertRedirect($show);
        $this->assertSame(1, $intent->refunds()->count());
        $this->assertDatabaseHas('admin_config_change_logs', [
            'admin_id' => $admin->id, 'config_key' => 'payments', 'action' => 'refund_recorded', 'subject_id' => $intent->id,
        ]);
    }

    private function customer(): User
    {
        $user = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $user->wallet()->create(['wallet_number' => 'PAY-'.Str::uuid(), 'balance' => 0, 'currency' => 'CNY']);

        return $user;
    }

    private function createIntent(User $user, string $status = 'pending'): PaymentIntent
    {
        $this->actingAs($user, 'sanctum');
        $response = $this->postJson('/api/v1/payments/intents', ['amount' => 1250, 'currency' => 'CNY'])
            ->assertCreated()->assertJsonPath('data.gateway', 'sandbox')->assertJsonPath('data.status', $status)
            ->assertJsonPath('data.amount', 1250);

        return PaymentIntent::where('uuid', $response->json('data.uuid'))->sole();
    }

    private function webhook(PaymentIntent $intent, array $overrides = [], ?string $signature = null): TestResponse
    {
        $payload = json_encode(array_replace([
            'id' => (string) Str::uuid(), 'type' => 'payment.succeeded', 'reference' => $intent->reference,
            'amount' => $intent->amount, 'currency' => $intent->currency,
        ], $overrides), JSON_THROW_ON_ERROR);

        return $this->call('POST', '/webhooks/payments/sandbox', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SANDBOX_SIGNATURE' => $signature ?? hash_hmac('sha256', $payload, 'test-payment-signing-key'),
        ], content: $payload);
    }
}
