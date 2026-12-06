<?php

namespace Acindyan\Anpay\Laravel\Events;

use Acindyan\Anpay\CheckoutSession;
use Acindyan\Anpay\Event;

/** Base for the checkout events. $session->customerRef is the order id you sent. */
abstract class CheckoutEvent
{
    public function __construct(public readonly Event $event, public readonly ?CheckoutSession $session) {}
}
