<?php

namespace Bytelayer\PayClient;

/** hex(hmac_sha256("{timestamp}.{METHOD}.{path}.{raw body}", app secret)), the same in both directions. */
final class Signature
{
    /** Seconds a signed request stays valid. */
    public const MAX_AGE = 300;

    public static function make(string $secret, string $timestamp, string $method, string $path, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.strtoupper($method).'.'.$path.'.'.$body, $secret);
    }
}
