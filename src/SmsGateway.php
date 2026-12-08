<?php

namespace CmsTechno\SmsGateway;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/**
 * The gateway's API: send a message, look one up, read the balance.
 *
 * Every send carries a reference (yours, or one made here). The gateway takes one reference once, so a send that
 * is tried again after a lost connection can never go out, or be charged, twice.
 */
class SmsGateway
{
    public const USER_AGENT = 'cms-laravel-sms-gateway/1';

    /** @param  array<string, mixed>  $config  config('sms-gateway') */
    public function __construct(protected array $config = []) {}

    /**
     * Send one message. Throws SmsGatewayException when the gateway refuses it (no credits, a wrong number, a
     * sender ID that is not approved, ...) or cannot be reached.
     *
     * @param  string|null  $reference  your own id for this message (at most 64 characters); sending the same
     *                                  reference again returns the first message and charges nothing
     */
    public function send(string $to, string $body, ?string $senderId = null, ?string $reference = null): SentMessage
    {
        $response = $this->request('POST', '/api/v1/messages', $this->payload($to, $body, $senderId, $reference));
        $message = $response->json('data.0');

        if (! is_array($message)) {
            throw new SmsGatewayException('unexpected_response', 'The SMS gateway answered without a message.', $response->status());
        }

        return SentMessage::fromArray($message);
    }

    /**
     * Send the same text to many numbers (at most 100) in one request. Nothing is thrown for a number the gateway
     * refuses: those are listed in the result with the reason.
     *
     * @param  list<string>  $to
     * @param  string|null  $reference  the gateway adds -1, -2, ... to it, one for each number
     */
    public function sendMany(array $to, string $body, ?string $senderId = null, ?string $reference = null): BatchResult
    {
        $response = $this->request('POST', '/api/v1/messages', $this->payload(array_values($to), $body, $senderId, $reference));

        return new BatchResult(
            sent: array_map(SentMessage::fromArray(...), array_values(array_filter((array) $response->json('data'), 'is_array'))),
            rejected: array_map(fn (array $row): array => [
                'to' => (string) ($row['to'] ?? ''),
                'code' => (string) ($row['error']['code'] ?? 'rejected'),
                'message' => (string) ($row['error']['message'] ?? ''),
            ], array_values(array_filter((array) $response->json('rejected'), 'is_array'))),
        );
    }

    /** Look a message up by the id the gateway gave it. */
    public function message(string $id): SentMessage
    {
        $response = $this->request('GET', '/api/v1/messages/'.rawurlencode($id));

        return SentMessage::fromArray((array) $response->json('data'));
    }

    /** The account's credits. */
    public function balance(): int
    {
        return (int) $this->request('GET', '/api/v1/balance')->json('data.balance');
    }

    /** A new reference for a send that came without one. */
    public static function newReference(): string
    {
        return 'ref-'.Str::uuid()->toString();
    }

    /**
     * @param  string|list<string>  $to
     * @return array<string, mixed>
     */
    protected function payload(string|array $to, string $body, ?string $senderId, ?string $reference): array
    {
        $senderId ??= $this->config['sender_id'] ?? null;

        if (! is_string($senderId) || $senderId === '') {
            throw SmsGatewayException::notConfigured('No sender ID: pass one, or set SMS_GATEWAY_SENDER_ID.');
        }

        return [
            'to' => $to,
            'body' => $body,
            'sender_id' => $senderId,
            'client_reference' => $reference ?? static::newReference(),
        ];
    }

    /** @param  array<string, mixed>|null  $payload */
    protected function request(string $method, string $path, ?array $payload = null): Response
    {
        $key = (string) ($this->config['key'] ?? '');
        $base = rtrim((string) ($this->config['url'] ?? ''), '/');

        if ($key === '' || $base === '') {
            throw SmsGatewayException::notConfigured('The SMS gateway is not set up: SMS_GATEWAY_KEY is missing.');
        }

        // The body is made once and sent byte for byte, because the signature is of these exact bytes.
        $body = $payload === null ? '' : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $tries = 1 + max(0, (int) ($this->config['retries'] ?? 1));

        for ($try = 1; ; $try++) {
            try {
                $response = $this->signed($method, $base.$path, $body, $key)->send($method, $base.$path);
            } catch (ConnectionException $e) {
                if ($try < $tries) {
                    $this->pause();

                    continue;
                }

                throw new SmsGatewayException('connection_failed', 'The SMS gateway could not be reached.', 0, $e);
            }

            if ($response->serverError() && $try < $tries) {
                $this->pause();

                continue;
            }

            break;
        }

        if ($response->failed()) {
            throw SmsGatewayException::fromResponse($response);
        }

        return $response;
    }

    protected function signed(string $method, string $url, string $body, string $key): \Illuminate\Http\Client\PendingRequest
    {
        $request = Http::withToken($key)
            ->acceptJson()
            ->withUserAgent(self::USER_AGENT)
            ->timeout((int) ($this->config['timeout'] ?? 15))
            ->connectTimeout((int) ($this->config['connect_timeout'] ?? 5))
            ->withoutRedirecting();

        if ($body !== '') {
            $request = $request->withBody($body, 'application/json');
        }

        $secret = (string) ($this->config['signing_secret'] ?? '');

        if ($secret !== '') {
            // Signed afresh on every try: the time is part of the signature, and the gateway takes each one once.
            $request = $request->withHeaders([
                Signature::REQUEST_HEADER => Signature::forRequest(
                    $secret, Carbon::now()->getTimestamp(), $method, (string) parse_url($url, PHP_URL_PATH), $body,
                ),
            ]);
        }

        return $request;
    }

    protected function pause(): void
    {
        Sleep::for(max(0, (int) ($this->config['retry_pause_ms'] ?? 1100)))->milliseconds();
    }
}
