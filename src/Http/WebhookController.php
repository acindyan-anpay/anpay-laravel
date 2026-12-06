<?php

namespace Acindyan\Anpay\Laravel\Http;

use Acindyan\Anpay\Exceptions\SignatureVerificationException;
use Acindyan\Anpay\Laravel\Events\AnpayFailed;
use Acindyan\Anpay\Laravel\Events\AnpayOfflinePending;
use Acindyan\Anpay\Laravel\Events\AnpayPaid;
use Acindyan\Anpay\Laravel\Events\AnpayRefunded;
use Acindyan\Anpay\Laravel\Events\WebhookReceived;
use Acindyan\Anpay\Webhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * POST /anpay/webhook. Verifies the signature, ignores repeats of the same
 * event, then fires Laravel events. Listen to AnpayPaid to mark orders paid.
 */
class WebhookController
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $event = Webhook::constructEvent($request->getContent(), $request->header('X-Anpay-Signature'),
                (string) config('anpay.webhook_secret'), (int) config('anpay.webhook.tolerance', 300));
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        // anpay may deliver an event more than once.
        if (! Cache::add('anpay:event:'.$event->id, true, now()->addHours((int) config('anpay.webhook.dedupe_hours', 72)))) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        try {
            event(new WebhookReceived($event));
            $session = $event->session();
            $typed = match ($event->type) {
                'checkout.paid' => new AnpayPaid($event, $session),
                'checkout.failed', 'checkout.cancelled', 'checkout.expired', 'checkout.offline_rejected' => new AnpayFailed($event, $session),
                'checkout.offline_pending' => new AnpayOfflinePending($event, $session),
                'checkout.refunded' => new AnpayRefunded($event, $session),
                default => null,
            };
            if ($typed) {
                event($typed);
            }
        } catch (\Throwable $e) {
            // A listener failed: answer 500 so anpay retries, and don't treat the retry as a repeat.
            Cache::forget('anpay:event:'.$event->id);
            throw $e;
        }

        return response()->json(['received' => true]);
    }
}
