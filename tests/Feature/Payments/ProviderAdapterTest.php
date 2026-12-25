<?php

namespace Tests\Feature\Payments;

use App\Enums\Payment\IntentStatus;
use App\Enums\Payment\PaymentStatus;
use App\Enums\Payment\PaymentType;
use App\Enums\Payment\RefundStatus;
use App\Models\Payment;
use App\Services\Payment\Drivers\PayPalDriver;
use App\Services\Payment\Drivers\StripeDriver;
use App\Services\Payment\DTO\PaymentIntentData;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as OutgoingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class ProviderAdapterTest extends TestCase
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

        $this->assertTrue(app()->environment('testing'), 'Payment adapter tests require the testing application environment.');
        $this->assertSame('testing', $connection['database'] ?? null, 'Refusing to run against a non-testing database.');
        $this->assertTrue($local, 'Payment adapter tests require a local database connection.');
    }

    public function test_stripe_locally_verified_event_uses_received_amount(): void
    {
        config([
            'payments.gateways.stripe.enabled' => true,
            'payments.gateways.stripe.secret_key' => 'sk_test_fixture',
            'payments.gateways.stripe.webhook_secret' => 'whsec_fixture',
        ]);
        $body = json_encode([
            'id' => 'evt_fixture', 'type' => 'payment_intent.succeeded', 'object' => 'event',
            'data' => ['object' => [
                'object' => 'payment_intent', 'id' => 'pi_fixture', 'currency' => 'usd',
                'amount' => 1250, 'amount_received' => 1234,
            ]],
        ], JSON_THROW_ON_ERROR);
        $now = time();
        $signature = hash_hmac('sha256', $now.'.'.$body, 'whsec_fixture');
        $request = Request::create('/webhooks/payments/stripe', 'POST', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$now},v1={$signature}",
        ], content: $body);
        $event = app(StripeDriver::class)->verifyWebhook($request);

        $this->assertSame('pi_fixture', $event->reference);
        $this->assertSame('USD', $event->currency);
        $this->assertSame(1234, $event->amount);
        $this->assertSame(IntentStatus::Succeeded, $event->status);
    }

    public function test_stripe_hosted_checkout_webhooks_keep_order_binding_and_terminal_states(): void
    {
        config([
            'payments.gateways.stripe.enabled' => true,
            'payments.gateways.stripe.secret_key' => 'sk_test_fixture',
            'payments.gateways.stripe.webhook_secret' => 'whsec_fixture',
        ]);
        $driver = app(StripeDriver::class);
        $createEvent = function (string $type, string $paymentStatus = 'paid') use ($driver) {
            $body = json_encode([
                'id' => 'evt_'.Str::random(12), 'type' => $type, 'object' => 'event',
                'data' => ['object' => [
                    'object' => 'checkout.session', 'id' => 'cs_fixture', 'client_reference_id' => 'intent-fixture',
                    'payment_status' => $paymentStatus, 'amount_total' => 1250, 'currency' => 'cny',
                    'metadata' => ['intent_uuid' => 'intent-fixture'],
                ]],
            ], JSON_THROW_ON_ERROR);
            $now = time();
            $signature = hash_hmac('sha256', $now.'.'.$body, 'whsec_fixture');

            return $driver->verifyWebhook(Request::create('/webhooks/payments/stripe', 'POST', server: [
                'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$now},v1={$signature}",
            ], content: $body));
        };

        $paid = $createEvent('checkout.session.completed');
        $this->assertSame('cs_fixture', $paid->reference);
        $this->assertSame('intent-fixture', $paid->intentUuid);
        $this->assertSame(1250, $paid->amount);
        $this->assertSame('CNY', $paid->currency);
        $this->assertSame(IntentStatus::Succeeded, $paid->status);
        $this->assertNull($createEvent('checkout.session.completed', 'unpaid')->status);
        $this->assertSame(IntentStatus::Expired, $createEvent('checkout.session.expired')->status);
        $this->assertSame(IntentStatus::Failed, $createEvent('checkout.session.async_payment_failed')->status);
    }

    public function test_legacy_stripe_and_paypal_callbacks_still_credit_legacy_payments(): void
    {
        Notification::fake();
        Http::preventStrayRequests();
        config([
            'payment.providers.stripe.webhook.secret' => 'whsec_legacy_fixture',
            'payment.providers.stripe.webhook.webhook_tolerance' => 300,
            'payment.providers.paypal.mode' => 'sandbox',
            'payment.providers.paypal.credentials.client_id' => 'fixture-client',
            'payment.providers.paypal.credentials.secret_key' => 'fixture-secret',
            'payments.gateways.stripe.enabled' => false,
            'payments.gateways.paypal.enabled' => false,
        ]);
        $user = $this->makeUser();
        $wallet = $user->wallet()->create(['wallet_number' => 'LEGACY-'.Str::uuid(), 'balance' => 0, 'currency' => 'USD']);
        $legacy = [];
        foreach (['stripe' => 'cs_', 'paypal' => 'ORDER-'] as $gateway => $prefix) {
            $legacy[$gateway] = Payment::create([
                'user_id' => $user->id, 'payment_uuid' => (string) Str::uuid(),
                'payment_method' => $gateway, 'reference_id' => $prefix.Str::random(18), 'amount' => '12.50', 'currency' => 'USD',
                'status' => PaymentStatus::PENDING, 'payment_type' => PaymentType::DEPOSIT,
            ]);
        }

        $body = json_encode([
            'id' => 'evt_legacy_fixture', 'type' => 'checkout.session.completed', 'object' => 'event',
            'data' => ['object' => [
                'object' => 'checkout.session', 'id' => $legacy['stripe']->reference_id,
                'payment_status' => 'paid', 'amount_total' => 1250, 'currency' => 'usd',
            ]],
        ], JSON_THROW_ON_ERROR);
        $now = time();
        $signature = hash_hmac('sha256', $now.'.'.$body, 'whsec_legacy_fixture');
        $this->call('POST', '/payment/stripe/webhook', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$now},v1={$signature}",
        ], content: $body)->assertOk();

        $paypalReference = $legacy['paypal']->reference_id;
        Http::fake([
            'https://api.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'fake-token']),
            'https://api.sandbox.paypal.com/v2/checkout/orders/'.$paypalReference.'/capture' => Http::response(['status' => 'COMPLETED']),
        ]);
        $this->get(route('callback.paypal.success', ['token' => 'unregistered-order']))->assertRedirect();
        Http::assertNothingSent();
        $this->get(route('callback.paypal.success', ['token' => $paypalReference]))->assertRedirect();
        $this->assertSame(PaymentStatus::COMPLETED, $legacy['stripe']->refresh()->status);
        $this->assertSame(PaymentStatus::COMPLETED, $legacy['paypal']->refresh()->status);
        $this->assertSame('25.00', $wallet->refresh()->getRawOriginal('balance'));
    }

    public function test_paypal_create_capture_verify_and_refund_with_http_fakes(): void
    {
        config([
            'payments.gateways.paypal.enabled' => true,
            'payments.gateways.paypal.mode' => 'sandbox',
            'payments.gateways.paypal.client_id' => 'fixture-client',
            'payments.gateways.paypal.secret_key' => 'fixture-secret',
            'payments.gateways.paypal.webhook_id' => 'fixture-webhook',
        ]);
        Http::preventStrayRequests();
        $url = 'https://api.sandbox.paypal.com';
        $amount = ['value' => '12.50', 'currency_code' => 'USD'];
        $order = [
            'id' => 'ORDER-FIXTURE',
            'purchase_units' => [['amount' => $amount]],
            'links' => [['rel' => 'approve', 'href' => 'https://example.com/approve']],
        ];
        $captured = $order;
        $captured['purchase_units'][0]['payments']['captures'][0] = ['id' => 'CAPTURE-FIXTURE', 'status' => 'COMPLETED', 'amount' => $amount];
        Http::fake([
            $url.'/v1/oauth2/token' => Http::response(['access_token' => 'fake-token']),
            $url.'/v2/checkout/orders' => Http::response($order, 201),
            $url.'/v2/checkout/orders/ORDER-FIXTURE' => Http::response($captured),
            $url.'/v2/checkout/orders/ORDER-FIXTURE/capture' => Http::response(['status' => 'COMPLETED']),
            $url.'/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
            $url.'/v2/payments/captures/CAPTURE-FIXTURE/refund' => Http::response([
                'id' => 'REFUND-FIXTURE', 'status' => 'COMPLETED', 'amount' => ['value' => '4.00', 'currency_code' => 'USD'],
            ]),
        ]);

        $driver = app(PayPalDriver::class);
        $intent = $driver->createIntent(new PaymentIntentData(1250, 'USD', 'Fixture', uuid: 'fixture-operation'));
        $this->assertSame('ORDER-FIXTURE', $intent->referenceId);
        $this->assertSame(1250, $intent->amount);
        $this->assertSame('https://example.com/approve', $intent->url);
        $this->assertTrue($driver->captureIntent($intent->referenceId));
        $this->assertSame(IntentStatus::Succeeded, $driver->retrieve($intent->referenceId)->status);

        $payload = [
            'id' => 'EVENT-FIXTURE', 'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => ['amount' => $amount, 'supplementary_data' => ['related_ids' => ['order_id' => $intent->referenceId]]],
        ];
        $event = $driver->verifyWebhook(Request::create('/webhooks/payments/paypal', 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYPAL_AUTH_ALGO' => 'SHA256withRSA', 'HTTP_PAYPAL_CERT_URL' => 'https://example.com/cert',
            'HTTP_PAYPAL_TRANSMISSION_ID' => 'transmission', 'HTTP_PAYPAL_TRANSMISSION_SIG' => 'signature',
            'HTTP_PAYPAL_TRANSMISSION_TIME' => '2026-12-12T00:00:00Z',
        ], content: json_encode($payload, JSON_THROW_ON_ERROR)));
        $this->assertSame($intent->referenceId, $event->reference);
        $this->assertSame(IntentStatus::Succeeded, $event->status);
        $this->assertSame(1250, $event->amount);
        $refund = $driver->refund($intent->referenceId, 400, 'Partial refund');
        $this->assertSame('REFUND-FIXTURE', $refund->reference);
        $this->assertSame(RefundStatus::Succeeded, $refund->status);
        $this->assertSame(400, $refund->amount);
        Http::assertSent(fn (OutgoingRequest $request) => $request->url() === $url.'/v1/notifications/verify-webhook-signature'
            && $request['webhook_id'] === 'fixture-webhook' && $request['transmission_sig'] === 'signature');
        Http::assertSent(fn (OutgoingRequest $request) => $request->url() === $url.'/v2/checkout/orders'
            && $request->hasHeader('PayPal-Request-Id', 'fixture-operation') && $request['purchase_units'][0]['amount']['value'] === '12.50');
    }
}
