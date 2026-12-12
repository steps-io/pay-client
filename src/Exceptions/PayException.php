<?php

namespace Bytelayer\PayClient\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

/** Pay refused the request or could not be reached. The message is the one returned by pay. */
class PayException extends RuntimeException
{
    /** @var int HTTP status, 0 when pay could not be reached */
    public $status;

    /** @var array<string, string[]> validation errors (status 422) */
    public $errors;

    public function __construct(string $message, int $status = 0, array $errors = [], ?Throwable $previous = null)
    {
        parent::__construct($message, $status, $previous);
        $this->status = $status;
        $this->errors = $errors;
    }

    public static function fromResponse(Response $response): self
    {
        return new self(
            (string) ($response->json('message') ?: 'Pay returned HTTP '.$response->status().'.'),
            $response->status(),
            (array) $response->json('errors')
        );
    }

    /**
     * The payment may or may not exist. Repeat the call with the same idempotency key.
     */
    public function isRetryable(): bool
    {
        return $this->status === 0 || $this->status === 409 || $this->status === 429 || ($this->status >= 500 && $this->status !== 502);
    }
}
