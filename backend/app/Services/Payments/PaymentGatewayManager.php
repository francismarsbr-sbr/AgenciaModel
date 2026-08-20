<?php

namespace App\Services\Payments;

use App\Exceptions\WalletException;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\Gateways\CryptoGateway;
use App\Services\Payments\Gateways\PagoMovilGateway;
use App\Services\Payments\Gateways\PayPalGateway;
use App\Services\Payments\Gateways\StripeGateway;
use App\Services\Payments\Gateways\ZelleGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    /** @var array<string, PaymentGatewayInterface> */
    protected array $gateways = [];

    public function __construct(
        StripeGateway $stripe,
        PayPalGateway $paypal,
        CryptoGateway $crypto,
        ZelleGateway $zelle,
        PagoMovilGateway $pagoMovil,
    ) {
        foreach ([$stripe, $paypal, $crypto, $zelle, $pagoMovil] as $gateway) {
            $this->gateways[$gateway->name()] = $gateway;
        }
    }

    public function gateway(string $name, bool $requireEnabled = true): PaymentGatewayInterface
    {
        if (! isset($this->gateways[$name])) {
            throw new InvalidArgumentException("Pasarela no soportada: {$name}");
        }

        $gateway = $this->gateways[$name];

        if ($requireEnabled && ! $gateway->isEnabled()) {
            throw new WalletException("La pasarela {$name} está deshabilitada.");
        }

        return $gateway;
    }

    /**
     * @return array<int, array{name: string, enabled: bool}>
     */
    public function available(): array
    {
        return collect($this->gateways)
            ->map(fn (PaymentGatewayInterface $g) => [
                'name' => $g->name(),
                'enabled' => $g->isEnabled(),
            ])
            ->values()
            ->all();
    }
}
