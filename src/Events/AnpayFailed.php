<?php

namespace Acindyan\Anpay\Laravel\Events;

/** checkout.failed / cancelled / expired / offline_rejected. $session->reason says why. */
class AnpayFailed extends CheckoutEvent {}
