<?php

namespace CmsTechno\SmsGateway\Testing;

use CmsTechno\SmsGateway\BatchResult;
use CmsTechno\SmsGateway\SentMessage;
use CmsTechno\SmsGateway\SmsGateway;
use CmsTechno\SmsGateway\SmsGatewayException;
use PHPUnit\Framework\Assert;

/** Stands in for the gateway in an app's tests (SmsGateway::fake()): records each send, calls nobody. */
class FakeSmsGateway extends SmsGateway
{
    /** @var list<array{to: string, body: string, sender_id: ?string, reference: string}> */
    public array $sent = [];

    /** @var array<string, SentMessage> */
    protected array $messages = [];

    protected ?SmsGatewayException $failure = null;

    protected int $credits = 1000;

    public function __construct()
    {
        parent::__construct([]);
    }

    /** Make every send fail the way the gateway would, e.g. failWith('insufficient_credits'). */
    public function failWith(string $errorCode, string $message = 'The fake gateway refused this.', int $status = 422): static
    {
        $this->failure = new SmsGatewayException($errorCode, $message, $status);

        return $this;
    }

    public function withBalance(int $credits): static
    {
        $this->credits = $credits;

        return $this;
    }

    public function send(string $to, string $body, ?string $senderId = null, ?string $reference = null): SentMessage
    {
        if ($this->failure) {
            throw $this->failure;
        }

        return $this->record($to, $body, $senderId, $reference ?? static::newReference());
    }

    public function sendMany(array $to, string $body, ?string $senderId = null, ?string $reference = null): BatchResult
    {
        if ($this->failure) {
            throw $this->failure;
        }

        $reference ??= static::newReference();
        $sent = [];

        foreach (array_values($to) as $i => $number) {
            $sent[] = $this->record((string) $number, $body, $senderId, count($to) > 1 ? $reference.'-'.($i + 1) : $reference);
        }

        return new BatchResult($sent, []);
    }

    public function message(string $id): SentMessage
    {
        return $this->messages[$id] ?? throw new SmsGatewayException('not_found', 'No such message.', 404);
    }

    public function balance(): int
    {
        return $this->credits;
    }

    /** At least one message was sent; with a callback, at least one it returns true for. */
    public function assertSent(?callable $callback = null): void
    {
        $matching = $callback ? array_filter($this->sent, fn (array $sms): bool => (bool) $callback($sms)) : $this->sent;

        Assert::assertNotEmpty($matching, 'The expected SMS was not sent.');
    }

    public function assertSentTo(string $to, ?string $containing = null): void
    {
        $this->assertSent(fn (array $sms): bool => $sms['to'] === $to && ($containing === null || str_contains($sms['body'], $containing)));
    }

    public function assertSentCount(int $count): void
    {
        Assert::assertCount($count, $this->sent, 'Expected '.$count.' SMS, '.count($this->sent).' were sent.');
    }

    public function assertNothingSent(): void
    {
        Assert::assertSame([], $this->sent, count($this->sent).' SMS were sent, none were expected.');
    }

    protected function record(string $to, string $body, ?string $senderId, string $reference): SentMessage
    {
        $this->sent[] = ['to' => $to, 'body' => $body, 'sender_id' => $senderId, 'reference' => $reference];

        $message = SentMessage::fromArray([
            'id' => 'fake-'.count($this->sent),
            'to' => $to,
            'sender_id' => $senderId,
            'status' => 'queued',
            'client_reference' => $reference,
        ]);

        return $this->messages[$message->id] = $message;
    }
}
