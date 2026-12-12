<?php

namespace Bytelayer\PayClient\DTO;

final class Merchant
{
    public function __construct(
        public string $externalRef,
        public string $name,
        public ?string $email,
        public ?string $phone,
        public string $collectionMode,
        public bool $isActive
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['external_ref'],
            $data['name'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['collection_mode'],
            (bool) $data['is_active']
        );
    }
}
