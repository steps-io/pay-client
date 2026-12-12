<?php

namespace Bytelayer\PayClient\Tests;

use Bytelayer\PayClient\Exceptions\InvalidWebhookSignature;
use Bytelayer\PayClient\WebhookVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WebhookTest extends TestCase
{
    private function headers(string $body, ?int $timestamp = null, string $secret = 's3cret'): array
    {
        $timestamp = $timestamp ?? time();

        return [
            'HTTP_X_PAY_EVENT' => 'payment.paid',
            'HTTP_X_PAY_DELIVERY' => '7',
            'HTTP_X_PAY_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_PAY_SIGNATURE' => hash_hmac('sha256', "{$timestamp}.POST./pay/webhook.{$body}", $secret),
            'CONTENT_TYPE' => 'application/json',
        ];
    }

    public function test_the_middleware_only_lets_signed_requests_through(): void
    {
        Route::post('/pay/webhook', function (Request $request, WebhookVerifier $verifier) {
            $event = $verifier->parse($request);

            return [$event->event, $event->deliveryId, $event->payment->id];
        })->middleware('pay.webhook');

        $body = json_encode($this->payment(['status' => 'paid']));
        $post = function (array $headers, string $content) {
            return $this->call('POST', '/pay/webhook', [], [], [], $headers, $content);
        };

        $post($this->headers($body), $body)->assertOk()->assertExactJson(['payment.paid', '7', '0199-uuid']);
        $post($this->headers($body), str_replace('15050', '1', $body))->assertStatus(401);
        $post($this->headers($body, null, 'other'), $body)->assertStatus(401);
        $post($this->headers($body, time() - 301), $body)->assertStatus(401);
        $post([], $body)->assertStatus(401);
    }

    public function test_the_event_comes_from_the_signed_body(): void
    {
        $body = json_encode($this->payment(['status' => 'failed']));
        $request = Request::create('/pay/webhook', 'POST', [], [], [], $this->headers($body), $body);

        $this->assertSame('payment.failed', $this->app->make(WebhookVerifier::class)->parse($request)->event);
    }

    public function test_parse_rejects_unsigned_requests(): void
    {
        $this->expectException(InvalidWebhookSignature::class);
        $this->app->make(WebhookVerifier::class)->parse(Request::create('/pay/webhook', 'POST'));
    }

    public function test_it_rejects_everything_without_a_secret(): void
    {
        $body = '{}';
        $request = Request::create('/pay/webhook', 'POST', [], [], [], $this->headers($body, null, ''), $body);

        $this->assertFalse((new WebhookVerifier(''))->isValid($request));
    }
}
