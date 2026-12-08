<?php

namespace CmsTechno\SmsGateway;

/**
 * The two signatures the gateway uses. Both are "t=<unix time>,v1=<HMAC-SHA256>", so an old one can be told
 * from a fresh one.
 *
 *  - A request to the gateway (X-Request-Signature) signs "<time>.<METHOD>.<path>.<raw body>" with the API key's
 *    signing secret.
 *  - A delivery report from the gateway (X-Webhook-Signature) signs "<time>.<raw body>" with the account's
 *    webhook secret.
 */
final class Signature
{
    public const REQUEST_HEADER = 'X-Request-Signature';

    public const WEBHOOK_HEADER = 'X-Webhook-Signature';

    /** The header value for a request. $path is the address without host or query, e.g. /api/v1/messages. */
    public static function forRequest(string $secret, int $time, string $method, string $path, string $body): string
    {
        return 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.strtoupper($method).'.'.$path.'.'.$body, $secret);
    }

    /** The header value the gateway puts on a delivery report. Useful in an app's own tests. */
    public static function forWebhook(string $secret, int $time, string $payload): string
    {
        return 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$payload, $secret);
    }

    /**
     * Is this delivery report really from the gateway, and fresh? $payload is the raw request body, exactly as
     * it arrived; $header is the X-Webhook-Signature header.
     */
    public static function webhookIsValid(string $payload, ?string $header, string $secret, int $tolerance = 300, ?int $now = null): bool
    {
        if ($secret === '' || $header === null || ! preg_match('/^t=(\d{1,12}),v1=([0-9a-f]{64})$/', trim($header), $found)) {
            return false;
        }

        $time = (int) $found[1];

        if (abs(($now ?? time()) - $time) > $tolerance) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $time.'.'.$payload, $secret), $found[2]);
    }
}
