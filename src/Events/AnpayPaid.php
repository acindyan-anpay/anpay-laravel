<?php

namespace Acindyan\Anpay\Laravel\Events;

/** checkout.paid: the gateway confirmed it and anpay checked it. Safe to deliver. */
class AnpayPaid extends CheckoutEvent {}
