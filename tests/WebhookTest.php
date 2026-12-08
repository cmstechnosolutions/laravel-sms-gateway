<?php

namespace CmsTechno\SmsGateway\Tests;

use CmsTechno\SmsGateway\Events\DeliveryReportReceived;
use CmsTechno\SmsGateway\Signature;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;

class WebhookTest extends TestCase
{
    private function report(string $payload, ?string $signature): TestResponse
    {
        return $this->call('POST', '/sms-gateway/webhook', server: array_filter([
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        ]), content: $payload);
    }

    public function test_a_signed_report_fires_the_event(): void
    {
        Event::fake([DeliveryReportReceived::class]);

        $this->report(self::VECTOR_WEBHOOK_PAYLOAD, Signature::forWebhook(self::WEBHOOK_SECRET, time(), self::VECTOR_WEBHOOK_PAYLOAD))
            ->assertNoContent();

        Event::assertDispatched(fn (DeliveryReportReceived $event): bool => $event->report->id === '01JVECTOR'
            && $event->report->isDelivered()
            && $event->report->reference === 'vector-1'
            && $event->report->to === '+94771234567'
            && $event->report->errorCode === null);
    }

    public function test_a_report_that_is_unsigned_wrongly_signed_or_old_is_refused(): void
    {
        Event::fake([DeliveryReportReceived::class]);

        $this->report(self::VECTOR_WEBHOOK_PAYLOAD, null)->assertForbidden();
        $this->report(self::VECTOR_WEBHOOK_PAYLOAD, Signature::forWebhook('another-secret', time(), self::VECTOR_WEBHOOK_PAYLOAD))->assertForbidden();
        $this->report(self::VECTOR_WEBHOOK_PAYLOAD.' ', Signature::forWebhook(self::WEBHOOK_SECRET, time(), self::VECTOR_WEBHOOK_PAYLOAD))->assertForbidden();
        $this->report(self::VECTOR_WEBHOOK_PAYLOAD, Signature::forWebhook(self::WEBHOOK_SECRET, time() - 600, self::VECTOR_WEBHOOK_PAYLOAD))->assertForbidden();

        Event::assertNotDispatched(DeliveryReportReceived::class);
    }

    public function test_every_report_is_refused_when_no_secret_is_set(): void
    {
        config(['sms-gateway.webhook_secret' => null]);

        $this->report(self::VECTOR_WEBHOOK_PAYLOAD, Signature::forWebhook('', time(), self::VECTOR_WEBHOOK_PAYLOAD))->assertForbidden();
    }

    public function test_a_signed_report_with_no_message_in_it_changes_nothing(): void
    {
        Event::fake([DeliveryReportReceived::class]);

        $this->report('{}', Signature::forWebhook(self::WEBHOOK_SECRET, time(), '{}'))->assertStatus(422);

        Event::assertNotDispatched(DeliveryReportReceived::class);
    }
}
