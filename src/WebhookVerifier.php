<?php

namespace Bytelayer\PayClient;

use Bytelayer\PayClient\DTO\Payment;
use Bytelayer\PayClient\DTO\WebhookEvent;
use Bytelayer\PayClient\Exceptions\InvalidWebhookSignature;
use Illuminate\Http\Request;

class WebhookVerifier
{
    public function __construct(private string $secret)
    {
    }

    public function isValid(Request $request): bool
    {
        $timestamp = (string) $request->header('X-Pay-Timestamp');

        if ($this->secret === '' || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > Signature::MAX_AGE) {
            return false;
        }

        // Pay signs the full path of the webhook URL, including a sub-directory install.
        $path = $request->getBaseUrl().$request->getPathInfo();

        return hash_equals(
            Signature::make($this->secret, $timestamp, $request->method(), $path, $request->getContent()),
            (string) $request->header('X-Pay-Signature')
        );
    }

    /** @throws InvalidWebhookSignature */
    public function parse(Request $request): WebhookEvent
    {
        if (! $this->isValid($request)) {
            throw new InvalidWebhookSignature('Invalid pay webhook signature.');
        }

        $payment = Payment::fromArray(json_decode($request->getContent(), true));

        // The event header is not signed, so it is rebuilt from the signed body.
        return new WebhookEvent('payment.'.$payment->status, (string) $request->header('X-Pay-Delivery'), $payment);
    }
}
