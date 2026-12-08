<?php

namespace CmsTechno\SmsGateway\Tests;

use CmsTechno\SmsGateway\Facades\SmsGateway;
use CmsTechno\SmsGateway\Notifications\SmsGatewayChannel;
use CmsTechno\SmsGateway\Notifications\SmsGatewayMessage;
use CmsTechno\SmsGateway\SmsGatewayException;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;

class NotificationAndFakeTest extends TestCase
{
    public function test_a_notification_goes_out_as_an_sms(): void
    {
        Http::preventStrayRequests();
        $fake = SmsGateway::fake();

        (new Customer('+94771234567'))->notify(new BookingConfirmed(['smsGateway']));
        (new Customer('+94779999999'))->notify(new BookingConfirmed([SmsGatewayChannel::class], asText: true));
        (new Customer(null))->notify(new BookingConfirmed(['smsGateway']));

        $fake->assertSentCount(2);
        $fake->assertSentTo('+94771234567', 'Your booking is confirmed');
        $fake->assertSent(fn (array $sms): bool => $sms['to'] === '+94771234567' && $sms['sender_id'] === 'SALON' && $sms['reference'] === 'booking-7');
        $fake->assertSent(fn (array $sms): bool => $sms['to'] === '+94779999999' && $sms['sender_id'] === null);
    }

    public function test_the_fake_sends_nothing_and_can_be_asked_what_it_took(): void
    {
        Http::preventStrayRequests();
        $fake = SmsGateway::fake()->withBalance(7);

        $fake->assertNothingSent();

        $message = SmsGateway::send('+94771234567', 'Hello', reference: 'one');
        $batch = app(\CmsTechno\SmsGateway\SmsGateway::class)->sendMany(['+94770000001', '+94770000002'], 'Offer', reference: 'offer');

        $this->assertSame(['queued', 'one'], [$message->status, $message->reference]);
        $this->assertSame($message->id, SmsGateway::message($message->id)->id);
        $this->assertSame(['offer-1', 'offer-2'], [$batch->sent[0]->reference, $batch->sent[1]->reference]);
        $this->assertSame(7, SmsGateway::balance());
        $fake->assertSentCount(3);
    }

    public function test_the_fake_can_refuse_like_the_gateway(): void
    {
        $fake = SmsGateway::fake()->failWith('insufficient_credits', status: 402);

        try {
            SmsGateway::send('+94771234567', 'Hello');
            $this->fail('Nothing was thrown.');
        } catch (SmsGatewayException $e) {
            $this->assertSame(['insufficient_credits', 402], [$e->errorCode, $e->status]);
        }

        $fake->assertNothingSent();
    }
}

class Customer
{
    use Notifiable;

    public function __construct(public ?string $phone) {}

    public function routeNotificationForSmsGateway(): ?string
    {
        return $this->phone;
    }

    public function getKey(): int
    {
        return 1;
    }
}

class BookingConfirmed extends Notification
{
    /** @param  list<string>  $channels */
    public function __construct(private array $channels, private bool $asText = false) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toSmsGateway(object $notifiable): string|SmsGatewayMessage
    {
        return $this->asText
            ? 'Your booking is confirmed.'
            : SmsGatewayMessage::make('Your booking is confirmed for 10:30.')->from('SALON')->reference('booking-7');
    }
}
