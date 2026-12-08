<?php

namespace CmsTechno\SmsGateway;

use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

/**
 * The gateway refused a request, or could not be reached. $errorCode is the gateway's own code where it gave one
 * (insufficient_credits, invalid_number, sender_not_approved, opted_out, destination_not_allowed,
 * promotional_unavailable, account_suspended, unauthenticated, bad_signature, too_many_requests), otherwise one of
 * this package's: not_configured, connection_failed, invalid_request, not_found, gateway_error, http_error,
 * unexpected_response.
 */
class SmsGatewayException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function notConfigured(string $what): self
    {
        return new self('not_configured', $what);
    }

    public static function fromResponse(Response $response): self
    {
        $status = $response->status();
        $code = $response->json('error.code');
        $message = $response->json('error.message') ?? $response->json('message');

        if (! is_string($code) || $code === '') {
            $code = match (true) {
                $status === 404 => 'not_found',
                $status === 422 => 'invalid_request',
                $status === 429 => 'too_many_requests',
                $status >= 500 => 'gateway_error',
                default => 'http_error',
            };
        }

        return new self($code, is_string($message) && $message !== '' ? $message : 'HTTP '.$status.' from the SMS gateway.', $status);
    }

    public function is(string ...$codes): bool
    {
        return in_array($this->errorCode, $codes, true);
    }

    /** True when sending the same message again later could work (the gateway was down, or too busy). */
    public function isTemporary(): bool
    {
        return $this->is('connection_failed', 'gateway_error', 'too_many_requests');
    }
}
