<?php

namespace Acindyan\Anpay\Laravel\Facades;

use Acindyan\Anpay\Laravel\AnpayManager;
use Acindyan\Anpay\Laravel\Testing\AnpayFake;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Acindyan\Anpay\CheckoutSession checkout(array $params, ?string $idempotencyKey = null)
 * @method static \Illuminate\Http\RedirectResponse redirect(array $params, ?string $idempotencyKey = null)
 * @method static \Acindyan\Anpay\CheckoutSession retrieve(string $id)
 * @method static \Acindyan\Anpay\CheckoutSession cancel(string $id)
 * @method static array available(int $amount, ?string $currency = null, ?string $country = null)
 * @method static \Acindyan\Anpay\CheckoutSession confirmReturn(\Illuminate\Http\Request $request)
 * @method static \Acindyan\Anpay\Anpay client()
 */
class Anpay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AnpayManager::class;
    }

    /** In tests: no HTTP calls; checkouts are recorded and can be asserted or "paid". */
    public static function fake(): AnpayFake
    {
        static::swap($fake = new AnpayFake(config('anpay', [])));

        return $fake;
    }
}
