<?php

namespace CmsTechno\SmsGateway;

/** A delivery report the gateway posted to the app's webhook. */
final readonly class DeliveryReport
{
    public function __construct(
        public string $id,
        public string $status,
        public ?string $to = null,
        public ?string $errorCode = null,
        public ?string $reference = null,
        public ?string $deliveredAt = null,
    ) {}

    /** @param  array<string, mixed>  $data  the decoded webhook body */
    public static function fromArray(array $data): self
    {
        $text = fn (string $key): ?string => isset($data[$key]) && is_scalar($data[$key]) ? (string) $data[$key] : null;

        return new self(
            id: $text('id') ?? '',
            status: $text('status') ?? '',
            to: $text('to'),
            errorCode: $text('error_code'),
            reference: $text('client_reference'),
            deliveredAt: $text('delivered_at'),
        );
    }

    /** From the raw webhook body. Check the signature first (Signature::webhookIsValid). */
    public static function fromPayload(string $payload): self
    {
        $data = json_decode($payload, true);

        return self::fromArray(is_array($data) ? $data : []);
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
}
