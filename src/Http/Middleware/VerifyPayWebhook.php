<?php

namespace Bytelayer\PayClient\Http\Middleware;

use Bytelayer\PayClient\WebhookVerifier;
use Closure;
use Illuminate\Http\Request;

/** Route middleware alias: pay.webhook */
class VerifyPayWebhook
{
    public function __construct(private WebhookVerifier $verifier)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if (! $this->verifier->isValid($request)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        return $next($request);
    }
}
