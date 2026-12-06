<?php

namespace Acindyan\Anpay\Laravel\Events;

/** checkout.offline_pending: a bank slip was uploaded and is waiting for review. Don't deliver yet. */
class AnpayOfflinePending extends CheckoutEvent {}
