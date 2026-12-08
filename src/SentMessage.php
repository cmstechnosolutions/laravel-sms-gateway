<?php

namespace CmsTechno\SmsGateway;

/** One message as the gateway knows it: what a send returns, and what message($id) looks up. */
final readonly class SentMessage
{
    /** @param  array<string, mixed>  $raw  everything the gateway answered */
    public function __construct(
        public string $id,
        public string $to,
        public string $status,
        public ?string $senderId = null,
        public ?string $reference = null,
        public int $segments = 1,
        public int $cost = 0,
        public ?string $encoding = null,
        public bool $promotional = false,
        public ?string $sendAfter = null,
        public ?string $errorCode = null,
        public ?string $createdAt = null,
        public ?string $deliveredAt = null,
        public array $raw = [],
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            to: (string) ($data['to'] ?? ''),
            status: (string) ($data['status'] ?? ''),
            senderId: isset($data['sender_id']) ? (string) $data['sender_id'] : null,
            reference: isset($data['client_reference']) ? (string) $data['client_reference'] : null,
            segments: (int) ($data['segments'] ?? 1),
            cost: (int) ($data['cost'] ?? 0),
            encoding: isset($data['encoding']) ? (string) $data['encoding'] : null,
            promotional: (bool) ($data['promotional'] ?? false),
            sendAfter: isset($data['send_after']) ? (string) $data['send_after'] : null,
            errorCode: isset($data['error_code']) ? (string) $data['error_code'] : null,
            createdAt: isset($data['created_at']) ? (string) $data['created_at'] : null,
            deliveredAt: isset($data['delivered_at']) ? (string) $data['delivered_at'] : null,
            raw: $data,
        );
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /** Held back by the gateway until promotional messages may go out (send_after says when). */
    public function isHeld(): bool
    {
        return $this->status === 'queued' && $this->sendAfter !== null;
    }
}
