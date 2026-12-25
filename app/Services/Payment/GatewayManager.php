<?php

namespace App\Services\Payment;

use App\Contracts\Payments\PaymentGateway;
use App\Services\Currency\Fiat\FiatCurrencyService;
use App\Services\Payment\Exceptions\UnsupportedGatewayException;
use App\Settings\Acquiring\GatewaySettings;
use Closure;
use Illuminate\Contracts\Foundation\Application;

class GatewayManager
{
    private array $extensions = [];

    public function __construct(private Application $app) {}

    public function defaultName(): string
    {
        $name = $this->app->make(GatewaySettings::class)->default_gateway ?? config('payments.default');
        try {
            if ($this->acceptsNewPayments($name)) {
                return $name;
            }
        } catch (UnsupportedGatewayException) {
            // A previously selected provider may have been retired.
        }

        return 'stripe';
    }

    public function acceptsNewPayments(string $name): bool
    {
        $capabilities = $this->driver($name)->capabilities();

        return $capabilities->configured && in_array(FiatCurrencyService::CODE, $capabilities->currencies, true);
    }

    public function minimumForNewPayment(?string $name = null): int
    {
        return max(1, (int) config('payments.gateways.'.($name ?? $this->defaultName()).'.minimum_minor', 1));
    }

    public function driver(?string $name = null): PaymentGateway
    {
        $name ??= $this->defaultName();

        if (isset($this->extensions[$name])) {
            return ($this->extensions[$name])($this->app);
        }

        $definition = config('payments.gateways', [])[$name] ?? null;
        if (! isset($definition['driver'])) {
            throw new UnsupportedGatewayException("Unsupported payment gateway: {$name}.");
        }

        return $this->app->make($definition['driver']);
    }

    public function extend(string $name, Closure $resolver): void
    {
        $this->extensions[$name] = $resolver;
    }

    /** @return array<string, \App\Services\Payment\DTO\GatewayCapabilities> */
    public function capabilities(): array
    {
        $names = array_unique([...array_keys(config('payments.gateways')), ...array_keys($this->extensions)]);
        $capabilities = [];

        foreach ($names as $name) {
            $capabilities[$name] = $this->driver($name)->capabilities();
        }

        return $capabilities;
    }
}
