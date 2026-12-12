<?php

namespace Bytelayer\PayClient\DTO;

final class Payment
{
    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const EXPIRED = 'expired';

    public function __construct(
        public string $id,
        public string $status,
        public string $merchant,
        public string $reference,
        public string $amount,
        public int $amountCents,
        public string $currency,
        public ?string $method = null,
        public ?string $checkoutUrl = null,
        public array $metadata = [],
        public ?string $paidAt = null,
        public array $raw = []
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['status'],
            $data['merchant'],
            $data['reference'],
            $data['amount'],
            (int) $data['amount_cents'],
            $data['currency'],
            $data['method'] ?? null,
            $data['checkout_url'] ?? null,
            $data['metadata'] ?? [],
            $data['paid_at'] ?? null,
            $data
        );
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** Final: a paid payment never changes again. */
    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    /** Failed or expired. It can still become paid later if the customer retries in the same checkout. */
    public function isFailed(): bool
    {
        return $this->status === self::FAILED || $this->status === self::EXPIRED;
    }
}
