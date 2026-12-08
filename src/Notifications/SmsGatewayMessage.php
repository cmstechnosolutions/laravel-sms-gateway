<?php

namespace CmsTechno\SmsGateway\Notifications;

/** What a notification's toSmsGateway() returns when it needs more than the text. */
class SmsGatewayMessage
{
    public ?string $senderId = null;

    public ?string $reference = null;

    public function __construct(public string $body = '') {}

    public static function make(string $body = ''): static
    {
        return new static($body);
    }

    public function body(string $body): static
    {
        $this->body = $body;

        return $this;
    }

    /** An approved sender ID other than the default one. */
    public function from(string $senderId): static
    {
        $this->senderId = $senderId;

        return $this;
    }

    /** Your own id for this message, so sending it twice by mistake goes out once. */
    public function reference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }
}
