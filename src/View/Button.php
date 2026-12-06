<?php

namespace Acindyan\Anpay\Laravel\View;

use Acindyan\Anpay\CheckoutSession;
use Illuminate\View\Component;

/**
 * <x-anpay-button :session="$session">Pay now</x-anpay-button>
 * A link to a checkout you created on the server (never let the browser choose the amount).
 */
class Button extends Component
{
    public function __construct(public ?CheckoutSession $session = null, public ?string $url = null) {}

    public function href(): string
    {
        return $this->session?->url ?? (string) $this->url;
    }

    public function render()
    {
        return view('anpay::button');
    }
}
