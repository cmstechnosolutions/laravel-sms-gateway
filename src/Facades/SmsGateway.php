<?php

namespace CmsTechno\SmsGateway\Facades;

use CmsTechno\SmsGateway\Testing\FakeSmsGateway;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \CmsTechno\SmsGateway\SentMessage send(string $to, string $body, ?string $senderId = null, ?string $reference = null)
 * @method static \CmsTechno\SmsGateway\BatchResult sendMany(array $to, string $body, ?string $senderId = null, ?string $reference = null)
 * @method static \CmsTechno\SmsGateway\SentMessage message(string $id)
 * @method static int balance()
 *
 * @see \CmsTechno\SmsGateway\SmsGateway
 */
class SmsGateway extends Facade
{
    /** For tests: nothing leaves the machine, and what would have been sent can be checked. */
    public static function fake(): FakeSmsGateway
    {
        static::swap($fake = new FakeSmsGateway);

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return \CmsTechno\SmsGateway\SmsGateway::class;
    }
}
