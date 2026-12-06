<?php

namespace Acindyan\Anpay\Laravel;

use Acindyan\Anpay\Anpay as Client;
use Acindyan\Anpay\CheckoutSession;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** What the Anpay facade calls. Config defaults are filled in for you. */
class AnpayManager
{
    private ?Client $client = null;

    /** @param  Closure(): Client  $factory */
    public function __construct(private readonly Closure $factory, protected readonly array $config = []) {}

    public function client(): Client
    {
        return $this->client ??= ($this->factory)();
    }

    /**
     * Create a checkout. amount is in minor units (150000 = LKR 1,500.00).
     * currency, return_url and cancel_url default to config('anpay.*').
     */
    public function checkout(array $params, ?string $idempotencyKey = null): CheckoutSession
    {
        $params += array_filter([
            'currency' => $this->config['currency'] ?? 'LKR',
            'return_url' => $this->config['return_url'] ?? null,
            'cancel_url' => $this->config['cancel_url'] ?? null,
        ]);

        return $this->client()->checkoutSessions->create($params, $idempotencyKey);
    }

    /** Create a checkout and send the customer to it. */
    public function redirect(array $params, ?string $idempotencyKey = null): RedirectResponse
    {
        return redirect()->away($this->checkout($params, $idempotencyKey)->url);
    }

    public function retrieve(string $id): CheckoutSession
    {
        return $this->client()->checkoutSessions->retrieve($id);
    }

    public function cancel(string $id): CheckoutSession
    {
        return $this->client()->checkoutSessions->cancel($id);
    }

    public function available(int $amount, ?string $currency = null, ?string $country = null): array
    {
        return $this->client()->gateways->available($amount, $currency ?? ($this->config['currency'] ?? 'LKR'), $country);
    }

    /** On your return_url route: checks anpay's signature, then fetches the real state. Deliver only if ->isPaid(). */
    public function confirmReturn(Request $request): CheckoutSession
    {
        return $this->client()->confirmReturn($request->query(), (string) ($this->config['webhook_secret'] ?? ''));
    }
}
