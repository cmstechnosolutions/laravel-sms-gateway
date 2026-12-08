<?php

namespace CmsTechno\SmsGateway\Tests;

use CmsTechno\SmsGateway\Signature;

class SignatureTest extends TestCase
{
    public function test_a_request_signature_is_the_value_the_gateway_expects(): void
    {
        $this->assertSame(
            self::VECTOR_REQUEST_SIGNATURE,
            Signature::forRequest(self::SIGNING_SECRET, self::VECTOR_TIME, 'post', '/api/v1/messages', self::VECTOR_BODY),
        );

        $this->assertSame(
            self::VECTOR_GET_SIGNATURE,
            Signature::forRequest(self::SIGNING_SECRET, self::VECTOR_TIME, 'GET', '/api/v1/balance', ''),
        );
    }

    public function test_a_webhook_signature_from_the_gateway_is_accepted(): void
    {
        $this->assertSame(self::VECTOR_WEBHOOK_SIGNATURE, Signature::forWebhook(self::WEBHOOK_SECRET, self::VECTOR_TIME, self::VECTOR_WEBHOOK_PAYLOAD));

        $this->assertTrue(Signature::webhookIsValid(
            self::VECTOR_WEBHOOK_PAYLOAD, self::VECTOR_WEBHOOK_SIGNATURE, self::WEBHOOK_SECRET, now: self::VECTOR_TIME + 60,
        ));
    }

    public function test_a_webhook_is_refused_when_anything_about_it_is_wrong(): void
    {
        $valid = fn (string $payload, ?string $header, string $secret, int $now): bool => Signature::webhookIsValid($payload, $header, $secret, 300, $now);

        // A changed body, another secret, no secret, no header, a header in another shape.
        $this->assertFalse($valid(self::VECTOR_WEBHOOK_PAYLOAD.' ', self::VECTOR_WEBHOOK_SIGNATURE, self::WEBHOOK_SECRET, self::VECTOR_TIME));
        $this->assertFalse($valid(self::VECTOR_WEBHOOK_PAYLOAD, self::VECTOR_WEBHOOK_SIGNATURE, 'another-secret', self::VECTOR_TIME));
        $this->assertFalse($valid(self::VECTOR_WEBHOOK_PAYLOAD, self::VECTOR_WEBHOOK_SIGNATURE, '', self::VECTOR_TIME));
        $this->assertFalse($valid(self::VECTOR_WEBHOOK_PAYLOAD, null, self::WEBHOOK_SECRET, self::VECTOR_TIME));
        $this->assertFalse($valid(self::VECTOR_WEBHOOK_PAYLOAD, 'v1=abc', self::WEBHOOK_SECRET, self::VECTOR_TIME));

        // The right signature, sent again six minutes later, or dated six minutes ahead.
        $this->assertFalse($valid(self::VECTOR_WEBHOOK_PAYLOAD, self::VECTOR_WEBHOOK_SIGNATURE, self::WEBHOOK_SECRET, self::VECTOR_TIME + 360));
        $this->assertFalse($valid(self::VECTOR_WEBHOOK_PAYLOAD, self::VECTOR_WEBHOOK_SIGNATURE, self::WEBHOOK_SECRET, self::VECTOR_TIME - 360));
    }
}
