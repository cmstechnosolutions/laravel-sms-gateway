# Laravel SMS Gateway

[![Latest version](https://img.shields.io/packagist/v/cmstechnosolutions/laravel-sms-gateway.svg)](https://packagist.org/packages/cmstechnosolutions/laravel-sms-gateway)
[![Tests](https://github.com/cmstechnosolutions/laravel-sms-gateway/actions/workflows/tests.yml/badge.svg)](https://github.com/cmstechnosolutions/laravel-sms-gateway/actions/workflows/tests.yml)
[![PHP version](https://img.shields.io/packagist/dependency-v/cmstechnosolutions/laravel-sms-gateway/php.svg)](https://packagist.org/packages/cmstechnosolutions/laravel-sms-gateway)
[![License](https://img.shields.io/packagist/l/cmstechnosolutions/laravel-sms-gateway.svg)](LICENSE)

Send SMS from a Laravel app through the [CMS Techno Solutions SMS gateway](https://sms.cmstechnosolutions.com).

- Signed requests, so a stolen API key alone cannot send.
- Safe retries: a message is never sent or charged twice.
- Delivery reports, checked by signature.
- A Laravel notification channel.
- A fake for your tests.

Needs PHP 8.2 or newer and Laravel 12 or 13.

## Install

```bash
composer require cmstechnosolutions/laravel-sms-gateway
```

Add these to `.env`. The key and the signing secret come from the gateway's **Developers** page (make the key with *Require signed requests* ticked):

```dotenv
SMS_GATEWAY_KEY=sk_live_...
SMS_GATEWAY_SIGNING_SECRET=ss_...
SMS_GATEWAY_SENDER_ID=YourBrand
```

The sender ID must be one the gateway has approved for your account.

To change other settings, publish the config file:

```bash
php artisan vendor:publish --tag=sms-gateway-config
```

## Send a message

```php
use CmsTechno\SmsGateway\Facades\SmsGateway;

$message = SmsGateway::send('+94771234567', 'Your booking is confirmed.');

$message->id;        // the gateway's id for this message
$message->status;    // "queued"
$message->segments;  // how many SMS parts it takes
$message->cost;      // credits charged
```

Give your own reference to make a send safe to repeat. Sending the same reference again returns the first message and charges nothing:

```php
SmsGateway::send('+94771234567', 'Your booking is confirmed.', reference: 'booking-'.$booking->id);
```

Other calls:

```php
SmsGateway::send('+94771234567', 'Hello', senderId: 'OtherBrand');   // another approved sender ID
SmsGateway::sendMany(['+94771234567', '+94779876543'], 'We are open this Sunday.');   // up to 100 numbers
SmsGateway::message($id);   // look a message up
SmsGateway::balance();      // credits left
```

`sendMany()` does not throw for a number the gateway refuses. It returns the messages it took in `->sent` and the refused numbers, each with a reason, in `->rejected`.

## When a send fails

`send()` throws `CmsTechno\SmsGateway\SmsGatewayException`. Its `errorCode` says why:

| Code | Meaning |
|---|---|
| `insufficient_credits` | The account has too few credits. |
| `invalid_number` | The number is not a valid phone number. |
| `sender_not_approved` | The sender ID is not approved for the account. |
| `opted_out` | The number is on the account's blocked list. |
| `destination_not_allowed` | The account's plan does not cover this destination. |
| `promotional_unavailable` | Promotional messages cannot be sent yet. |
| `account_suspended` | The account is suspended. |
| `unauthenticated`, `bad_signature` | The key or the signing secret is wrong, or the server clock is more than 5 minutes off. |
| `too_many_requests` | Too many requests. Try again in a minute. |
| `connection_failed`, `gateway_error` | The gateway could not be reached or had a problem. |
| `not_configured` | The key or the sender ID is missing from `.env`. |

```php
try {
    SmsGateway::send($phone, $text, reference: $reference);
} catch (SmsGatewayException $e) {
    if ($e->isTemporary()) {
        // Down or busy: try the same reference again later.
    }

    report($e);
}
```

When the gateway cannot be reached or answers with a server error, the package tries once more by itself before it throws (`SMS_GATEWAY_RETRIES`, default 1).

## Notifications

```php
use CmsTechno\SmsGateway\Notifications\SmsGatewayMessage;

class BookingConfirmed extends Notification
{
    public function via(object $notifiable): array
    {
        return ['smsGateway'];
    }

    public function toSmsGateway(object $notifiable): SmsGatewayMessage|string
    {
        return SmsGatewayMessage::make('Your booking is confirmed for 10:30.')
            ->reference('booking-'.$this->booking->id);
    }
}
```

On the model that receives it:

```php
public function routeNotificationForSmsGateway(): ?string
{
    return $this->phone;
}
```

## Delivery reports

The gateway can call your app when a message is delivered or fails.

1. In the gateway's **Developers** page, set your webhook address and copy the webhook secret. A new address waits for the gateway's staff to approve it.
2. Add to `.env`:

   ```dotenv
   SMS_GATEWAY_WEBHOOK_SECRET=...
   SMS_GATEWAY_WEBHOOK_PATH=sms-gateway/webhook
   ```

   Your webhook address is then `https://your-app.example/sms-gateway/webhook`.
3. Listen for the event:

   ```php
   use CmsTechno\SmsGateway\Events\DeliveryReportReceived;

   Event::listen(function (DeliveryReportReceived $event) {
       $event->report->id;          // the gateway's message id
       $event->report->reference;   // your own reference
       $event->report->status;      // "delivered" or "failed"
       $event->report->errorCode;   // why it failed, when it did
   });
   ```

A report is accepted only when the gateway signed it with your webhook secret in the last 5 minutes. With no secret set, every report is refused.

If your app already has its own webhook route, leave `SMS_GATEWAY_WEBHOOK_PATH` empty and use the middleware `CmsTechno\SmsGateway\Http\VerifyWebhook`, or check the signature yourself:

```php
use CmsTechno\SmsGateway\DeliveryReport;
use CmsTechno\SmsGateway\Signature;

$valid = Signature::webhookIsValid(
    $request->getContent(),
    $request->header(Signature::WEBHOOK_HEADER),
    config('sms-gateway.webhook_secret'),
);

$report = DeliveryReport::fromPayload($request->getContent());
```

Always read the report from the raw body, as above. The signature covers those exact bytes.

## Testing your app

```php
use CmsTechno\SmsGateway\Facades\SmsGateway;

$sms = SmsGateway::fake();

// ... run the code that sends ...

$sms->assertSentTo('+94771234567', 'confirmed');
$sms->assertSentCount(1);
$sms->assertSent(fn (array $sms) => $sms['reference'] === 'booking-7');
$sms->assertNothingSent();

SmsGateway::fake()->failWith('insufficient_credits');   // every send throws, like the gateway would
```

With the fake, nothing leaves the machine.

## How requests are signed

A key made with *Require signed requests* needs this header on every request:

```
X-Request-Signature: t=<unix time>,v1=<HMAC-SHA256 of "<time>.<METHOD>.<path>.<body>" with the signing secret>
```

The package adds it for you. The time must be within 5 minutes of the gateway's clock, and a signed send is accepted once.

## Security

Please report a security problem privately, as [SECURITY.md](SECURITY.md) explains, not in a public issue.

## Changes

See [CHANGELOG.md](CHANGELOG.md).

## Licence

MIT.
