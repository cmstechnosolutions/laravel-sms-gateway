<?php

namespace CmsTechno\SmsGateway;

/** What sendMany() returns: the messages the gateway took, and the numbers it refused with the reason for each. */
final readonly class BatchResult
{
    /**
     * @param  list<SentMessage>  $sent
     * @param  list<array{to: string, code: string, message: string}>  $rejected
     */
    public function __construct(
        public array $sent,
        public array $rejected,
    ) {}

    public function allSent(): bool
    {
        return $this->rejected === [];
    }
}
