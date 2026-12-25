<?php

use App\Services\Payment\Drivers\AlipayGateway;
use App\Services\Payment\Drivers\PayPalDriver;
use App\Services\Payment\Drivers\SandboxGateway;
use App\Services\Payment\Drivers\StripeDriver;
use App\Services\Payment\Drivers\WechatPayGateway;

return [
    'default' => env('PAYMENT_DEFAULT_GATEWAY', in_array(env('APP_ENV'), ['local', 'testing'], true) ? 'sandbox' : 'stripe'),
    'expire_minutes' => 30,

    'gateways' => [
        'stripe' => [
            'driver' => StripeDriver::class,
            'enabled' => env('STRIPE_PAYMENTS_ENABLED', false),
            'secret_key' => env('STRIPE_SECRET_KEY'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
            'currencies' => ['CNY'],
            'minimum_minor' => (int) env('STRIPE_CNY_MINIMUM_MINOR', 500),
        ],
        'paypal' => [
            'driver' => PayPalDriver::class,
            'enabled' => env('PAYPAL_PAYMENTS_ENABLED', false),
            'client_id' => env('PAYPAL_CLIENT_ID'),
            'secret_key' => env('PAYPAL_SECRET_KEY'),
            'mode' => env('PAYPAL_MODE'),
            'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
            'currencies' => ['USD', 'EUR'],
        ],
        'sandbox' => [
            'driver' => SandboxGateway::class,
            'enabled' => env('PAYMENT_SANDBOX_ENABLED'),
            'outcome' => env('PAYMENT_SANDBOX_OUTCOME', 'succeeded'),
            'webhook_secret' => env('PAYMENT_SANDBOX_WEBHOOK_SECRET'),
            'currencies' => ['CNY'],
        ],
        'alipay' => [
            'driver' => AlipayGateway::class,
            'app_id' => env('ALIPAY_APP_ID'),
            'private_key' => env('ALIPAY_PRIVATE_KEY'),
            'public_key' => env('ALIPAY_PUBLIC_KEY'),
        ],
        'wechat' => [
            'driver' => WechatPayGateway::class,
            'app_id' => env('WECHAT_APP_ID'),
            'merchant_id' => env('WECHAT_MERCHANT_ID'),
            'private_key' => env('WECHAT_PRIVATE_KEY'),
            'certificate_serial' => env('WECHAT_CERTIFICATE_SERIAL'),
            'api_v3_key' => env('WECHAT_API_V3_KEY'),
        ],
    ],
];
