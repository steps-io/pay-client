<?php

namespace Bytelayer\PayClient;

use Bytelayer\PayClient\DTO\Merchant;
use Bytelayer\PayClient\DTO\Payment;
use Bytelayer\PayClient\Exceptions\PayException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class PayClient
{
    public function __construct(
        private string $baseUrl,
        private string $key,
        private string $secret,
        private int $timeout = 30
    ) {
        if ($key === '' || $secret === '') {
            throw new InvalidArgumentException('PAY_KEY and PAY_SECRET are not configured.');
        }

        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Start a payment and get the checkout URL.
     *
     * @param  array  $data  merchant, amount ("150.50") or amount_cents, reference, and optionally currency,
     *                       description, return_url, customer{name,email,phone,reference}, metadata, gateway_account_id
     * @param  string|null  $idempotencyKey  use one key per attempt to pay; repeating it returns the same payment
     *
     * @throws PayException
     */
    public function createPayment(array $data, ?string $idempotencyKey = null): Payment
    {
        $headers = $idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey];

        return Payment::fromArray($this->send('POST', '/api/v1/payments', $data, $headers));
    }

    /** @throws PayException */
    public function getPayment(string $id): Payment
    {
        return Payment::fromArray($this->send('GET', '/api/v1/payments/'.rawurlencode($id)));
    }

    /**
     * Register a merchant or update its contact data.
     *
     * @param  array  $data  external_ref, name, email?, phone?
     *
     * @throws PayException
     */
    public function upsertMerchant(array $data): Merchant
    {
        return Merchant::fromArray($this->send('POST', '/api/v1/merchants', $data));
    }

    /** @throws PayException */
    public function getMerchant(string $externalRef): Merchant
    {
        return Merchant::fromArray($this->send('GET', '/api/v1/merchants/'.rawurlencode($externalRef)));
    }

    private function send(string $method, string $path, ?array $data = null, array $headers = []): array
    {
        $body = $data === null ? '' : json_encode($data, JSON_THROW_ON_ERROR);
        $timestamp = (string) time();

        // The facade, not an injected Factory: in Laravel 8 Http::fake() only reaches the facade's instance.
        $request = Http::timeout($this->timeout)
            ->withHeaders(array_merge($headers, [
                'Accept' => 'application/json',
                'X-Pay-Key' => $this->key,
                'X-Pay-Timestamp' => $timestamp,
                'X-Pay-Signature' => Signature::make($this->secret, $timestamp, $method, $path, $body),
            ]));

        try {
            /** @var Response $response */
            $response = $data === null
                ? $request->get($this->baseUrl.$path)
                : $request->withBody($body, 'application/json')->post($this->baseUrl.$path);
        } catch (ConnectionException | GuzzleException $e) { // older Laravel versions leak some Guzzle errors (e.g. SSL)
            throw new PayException('Pay could not be reached.', 0, [], $e);
        }

        if (! $response->successful()) {
            throw PayException::fromResponse($response);
        }

        return (array) $response->json();
    }
}
