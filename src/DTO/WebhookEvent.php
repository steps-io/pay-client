<?php

namespace Bytelayer\PayClient\DTO;

final class WebhookEvent
{
    public function __construct(
        public string $event,       // payment.paid, payment.failed, payment.expired
        public string $deliveryId,  // the same for every retry of one webhook
        public Payment $payment
    ) {
    }
}
