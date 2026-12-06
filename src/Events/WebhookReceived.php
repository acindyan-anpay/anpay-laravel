<?php

namespace Acindyan\Anpay\Laravel\Events;

use Acindyan\Anpay\Event;

/** Every verified anpay webhook, whatever its type. */
class WebhookReceived
{
    public function __construct(public readonly Event $event) {}
}
