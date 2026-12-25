# bytelayer/pay-client

Laravel client for pay.bytelayer.com. Laravel 8 to 13, PHP 8.0+.

## Install

```bash
composer require bytelayer/pay-client
```

```dotenv
PAY_BASE_URL=https://pay.bytelayer.com
PAY_KEY=pk_...
PAY_SECRET=...
```

The key and secret come from the pay dashboard (Client Apps). The same screen holds the webhook URL and the hosts allowed in `return_url`.

## Start a payment

```php
use Bytelayer\PayClient\PayClient;

$payment = app(PayClient::class)->createPayment([
    'merchant' => 'tenant-1',          // external_ref of the merchant
    'amount' => '150.50',              // decimal string, or amount_cents
    'reference' => (string) $transaction->id,
    'return_url' => route('payments.return', $transaction),
    'customer' => ['name' => 'Ali Hassan', 'email' => 'ali@example.com', 'phone' => '+201000000000'],
], "transaction-{$transaction->id}");  // idempotency key

return redirect()->away($payment->checkoutUrl);
```

Register merchants first with `upsertMerchant(['external_ref' => 'tenant-1', 'name' => 'Academy'])`.

## When the customer returns

Pay adds `payment_id` and `status` to the return URL. Anyone can edit them, so always ask pay:

```php
$payment = app(PayClient::class)->getPayment($transaction->payment_id);

if ($payment->isPaid()) { /* grant access */ }
```

## Webhooks

```php
Route::post('pay/webhook', function (Request $request, WebhookVerifier $verifier) {
    $event = $verifier->parse($request);
    // $event->payment->reference, $event->payment->status
})->middleware('pay.webhook');
```

Exclude the route from CSRF protection. Pay retries for about 18 hours until it gets a 2xx answer.

- The same webhook can arrive more than once: make the handler idempotent.
- `paid` is final. Ignore a `failed` or `expired` webhook that arrives after it.
- `failed` and `expired` can still become `paid`.

## Errors

Every call throws `PayException` with `status`, `errors` and the message from pay. When `isRetryable()` is true, repeat the call with the same idempotency key. Status 502 means the gateway rejected the payment: start again with a new key.

## Tests

```bash
composer install
vendor/bin/phpunit
```
# pay-client
