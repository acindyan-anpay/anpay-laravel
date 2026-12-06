<?php

namespace Acindyan\Anpay\Laravel\Testing;

use Acindyan\Anpay\Anpay as Client;
use Acindyan\Anpay\CheckoutSession;
use Acindyan\Anpay\Exceptions\NotFoundException;
use Acindyan\Anpay\Laravel\AnpayManager;
use Illuminate\Http\Request;
use PHPUnit\Framework\Assert;

/** Anpay::fake(): records checkouts instead of calling anpay. */
class AnpayFake extends AnpayManager
{
    /** @var array<string, array> id => session data */
    public array $sessions = [];

    public function __construct(array $config = [])
    {
        parent::__construct(fn () => throw new \LogicException('Anpay::fake() makes no HTTP calls.'), $config);
    }

    public function client(): Client
    {
        throw new \LogicException('Anpay::fake() has no real client.');
    }

    public function checkout(array $params, ?string $idempotencyKey = null): CheckoutSession
    {
        $params += ['currency' => $this->config['currency'] ?? 'LKR', 'return_url' => $this->config['return_url'] ?? null];
        foreach ($this->sessions as $s) {
            if ($idempotencyKey !== null && ($s['_idempotency_key'] ?? null) === $idempotencyKey) {
                return CheckoutSession::fromArray($s);
            }
        }
        $id = 'cs_fake_'.bin2hex(random_bytes(8));
        $this->sessions[$id] = ['id' => $id, 'status' => 'open', 'amount' => (int) ($params['amount'] ?? 0), 'currency' => $params['currency'],
            'description' => (string) ($params['description'] ?? ''), 'customer_ref' => $params['customer_ref'] ?? null,
            'metadata' => $params['metadata'] ?? [], 'url' => 'https://anpay.test/pay/'.$id, 'livemode' => false,
            '_params' => $params, '_idempotency_key' => $idempotencyKey];

        return CheckoutSession::fromArray($this->sessions[$id]);
    }

    public function retrieve(string $id): CheckoutSession
    {
        if (! isset($this->sessions[$id])) {
            throw new NotFoundException('No such checkout session.', 404, 'not_found');
        }

        return CheckoutSession::fromArray($this->sessions[$id]);
    }

    public function cancel(string $id): CheckoutSession
    {
        $this->retrieve($id);
        $this->sessions[$id]['status'] = 'cancelled';

        return $this->retrieve($id);
    }

    public function available(int $amount, ?string $currency = null, ?string $country = null): array
    {
        return ['mode' => 'single', 'gateways' => [['gateway' => 'simulator', 'label' => 'Test gateway']], 'offline' => false, 'reason' => null, 'amount' => ''];
    }

    public function confirmReturn(Request $request): CheckoutSession
    {
        return $this->retrieve((string) $request->query('anpay_session'));
    }

    /** Mark a fake checkout paid (then retrieve()/confirmReturn() report it paid). */
    public function pay(string $id): void
    {
        $this->retrieve($id);
        $this->sessions[$id]['status'] = 'paid';
        $this->sessions[$id]['paid_at'] = now()->toIso8601String();
    }

    public function assertCheckoutCreated(?callable $check = null): void
    {
        $matching = array_filter($this->sessions, fn ($s) => $check === null || $check($s['_params']));
        Assert::assertNotEmpty($matching, 'No matching anpay checkout was created.');
    }

    public function assertNothingCreated(): void
    {
        Assert::assertEmpty($this->sessions, 'An anpay checkout was created.');
    }
}
