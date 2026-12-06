<?php

namespace Acindyan\Anpay\Laravel\Concerns;

use Acindyan\Anpay\CheckoutSession;
use Acindyan\Anpay\Laravel\Facades\Anpay;
use Illuminate\Support\Facades\Schema;

/**
 * For an order / invoice / booking model:
 *
 *   class Order extends Model { use Payable;
 *       public function anpayAmount(): int { return $this->total_cents; }
 *       public function anpayDescription(): string { return 'Order #'.$this->id; } }
 *
 *   return redirect()->away($order->anpayCheckout()->url);
 *
 * If the table has an `anpay_session_id` column, the session id is stored there.
 */
trait Payable
{
    abstract public function anpayAmount(): int;

    abstract public function anpayDescription(): string;

    public function anpayCurrency(): string
    {
        return config('anpay.currency', 'LKR');
    }

    public function anpayReference(): string
    {
        return (string) $this->getKey();
    }

    /** Customer details the gateway needs (first_name, last_name, email, phone, address, city, country). */
    public function anpayCustomer(): array
    {
        return [];
    }

    public function anpayCheckout(array $extra = []): CheckoutSession
    {
        $session = Anpay::checkout($extra + array_filter([
            'amount' => $this->anpayAmount(),
            'currency' => $this->anpayCurrency(),
            'description' => $this->anpayDescription(),
            'customer_ref' => $this->anpayReference(),
            'customer' => $this->anpayCustomer() ?: null,
        ]), class_basename($this).'-'.$this->getKey().'-'.$this->anpayAmount());

        if (Schema::hasColumn($this->getTable(), 'anpay_session_id')) {
            $this->forceFill(['anpay_session_id' => $session->id])->save();
        }

        return $session;
    }
}
