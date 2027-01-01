# acindyan/anpay-laravel

anpay for Laravel 11 and 12. It is built on [acindyan/anpay-php](https://github.com/acindyan-anpay/anpay-php).

```bash
composer require acindyan/anpay-laravel
php artisan anpay:install      # asks for the anpay address, secret key, webhook secret and return URL, writes .env, tests the key
```

In the anpay portal, under Sites → (your site):
- set the webhook URL to `https://your-site/anpay/webhook`;
- add your return URL to the allowed return URLs.

## Take a payment

```php
use Acindyan\Anpay\Laravel\Facades\Anpay;

Route::post('/orders/{order}/pay', function (Order $order) {
    return Anpay::redirect([
        'amount' => $order->total_cents,          // minor units
        'description' => 'Order #'.$order->id,
        'customer_ref' => (string) $order->id,
        'customer' => ['first_name' => $order->first_name, 'email' => $order->email, 'phone' => $order->phone],
    ], 'order-'.$order->id);                     // idempotency key
});
```

You can also use the `Payable` trait on your model and call `$order->anpayCheckout()`.

## Mark orders paid: listen to the webhook events

```php
use Acindyan\Anpay\Laravel\Events\AnpayPaid;

Event::listen(function (AnpayPaid $e) {
    Order::find($e->session->customerRef)?->markPaid($e->session->payment['gateway_txn_id'] ?? null);
});
```

- **Events:** `AnpayPaid`, `AnpayFailed`, `AnpayOfflinePending` (bank slip waiting for review, so don't deliver yet), `AnpayRefunded`, plus `WebhookReceived` for every event.
- **Checks:** the route verifies anpay's signature and ignores repeated events. This needs a shared cache, so not `array`.
- **Failures:** if a listener throws, the route answers 500 and anpay retries.

## Customer returns

```php
Route::get('/anpay/return', function (Request $request) {
    $session = Anpay::confirmReturn($request);   // checks the signature, then asks anpay
    return $session->isPaid() ? view('thanks') : view('payment-status', ['session' => $session]);
});
```

## Tests

```php
$fake = Anpay::fake();
$this->post("/orders/{$order->id}/pay")->assertRedirect();
$fake->assertCheckoutCreated(fn ($params) => $params['amount'] === 150000);
```

## Blade

```blade
<x-anpay-button :session="$session">Pay now</x-anpay-button>
```

Never let the browser choose the amount: create the checkout on the server and show its link.
