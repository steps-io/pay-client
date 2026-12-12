<?php

namespace Bytelayer\PayClient\Tests;

use Bytelayer\PayClient\Exceptions\PayException;
use Bytelayer\PayClient\PayClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

class PayClientTest extends TestCase
{
    private function client(): PayClient
    {
        return $this->app->make(PayClient::class);
    }

    public function test_it_creates_a_signed_payment(): void
    {
        Http::fake(['pay.test/*' => Http::response($this->payment(), 201)]);

        $payment = $this->client()->createPayment(['merchant' => 'tenant-1', 'amount' => '150.50', 'reference' => '9', 'description' => 'كورس'], 'tx-9');

        $this->assertSame('https://checkout.test/x', $payment->checkoutUrl);
        $this->assertSame(15050, $payment->amountCents);
        $this->assertSame([], $payment->metadata);
        $this->assertTrue($payment->isPending());

        Http::assertSent(function (Request $request) {
            $timestamp = $request->header('X-Pay-Timestamp')[0];
            $signature = hash_hmac('sha256', "{$timestamp}.POST./api/v1/payments.{$request->body()}", 's3cret');

            return $request->url() === 'https://pay.test/api/v1/payments'
                && $request->hasHeader('X-Pay-Key', 'pk_1')
                && $request->hasHeader('X-Pay-Signature', $signature)
                && $request->hasHeader('Idempotency-Key', 'tx-9')
                && $request->hasHeader('Content-Type', 'application/json')
                && json_decode($request->body(), true)['description'] === 'كورس';
        });
    }

    public function test_it_gets_a_payment(): void
    {
        Http::fake(['pay.test/*' => Http::response($this->payment(['status' => 'paid', 'method' => 'card']))]);

        $payment = $this->client()->getPayment('0199-uuid');

        $this->assertTrue($payment->isPaid());
        $this->assertSame('card', $payment->method);

        Http::assertSent(function (Request $request) {
            $timestamp = $request->header('X-Pay-Timestamp')[0];

            return $request->method() === 'GET'
                && $request->hasHeader('X-Pay-Signature', hash_hmac('sha256', "{$timestamp}.GET./api/v1/payments/0199-uuid.", 's3cret'));
        });
    }

    public function test_it_upserts_and_gets_merchants(): void
    {
        Http::fake(['pay.test/*' => Http::response(['external_ref' => 'tenant-1', 'name' => 'A', 'email' => null, 'phone' => null, 'collection_mode' => 'platform', 'is_active' => true])]);

        $this->assertSame('tenant-1', $this->client()->upsertMerchant(['external_ref' => 'tenant-1', 'name' => 'A'])->externalRef);
        $this->assertSame('platform', $this->client()->getMerchant('tenant-1')->collectionMode);
    }

    public function test_it_exposes_errors(): void
    {
        Http::fake(['pay.test/*' => Http::response(['message' => 'Bad amount', 'errors' => ['amount' => ['Bad amount']]], 422)]);

        try {
            $this->client()->createPayment([]);
            $this->fail('No exception');
        } catch (PayException $e) {
            $this->assertSame('Bad amount', $e->getMessage());
            $this->assertSame(422, $e->status);
            $this->assertSame(['amount' => ['Bad amount']], $e->errors);
            $this->assertFalse($e->isRetryable());
        }
    }

    /** @dataProvider transportErrors */
    #[DataProvider('transportErrors')]
    public function test_transport_errors_are_retryable(string $exception): void
    {
        Http::fake(function () use ($exception) {
            throw new $exception('refused', new PsrRequest('GET', 'https://pay.test'));
        });

        try {
            $this->client()->getPayment('x');
            $this->fail('No exception');
        } catch (PayException $e) {
            $this->assertSame(0, $e->status);
            $this->assertTrue($e->isRetryable());
        }
    }

    public static function transportErrors(): array
    {
        return [[ConnectException::class], [RequestException::class]];
    }

    public function test_it_requires_credentials(): void
    {
        config(['pay.secret' => null]);
        $this->expectException(InvalidArgumentException::class);
        $this->client();
    }
}
