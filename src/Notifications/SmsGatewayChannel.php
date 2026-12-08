<?php

namespace CmsTechno\SmsGateway\Notifications;

use CmsTechno\SmsGateway\SentMessage;
use CmsTechno\SmsGateway\SmsGateway;
use Illuminate\Notifications\Notification;

/**
 * Sends a notification as an SMS. The notification has toSmsGateway($notifiable), returning the text or an
 * SmsGatewayMessage; the notifiable has routeNotificationForSmsGateway(), returning the phone number.
 */
class SmsGatewayChannel
{
    public function __construct(protected SmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): ?SentMessage
    {
        $to = $notifiable->routeNotificationFor('smsGateway', $notification);
        $message = $notification->toSmsGateway($notifiable);

        if (is_string($message)) {
            $message = new SmsGatewayMessage($message);
        }

        if (! is_string($to) || $to === '' || ! $message instanceof SmsGatewayMessage || $message->body === '') {
            return null;
        }

        return $this->gateway->send($to, $message->body, $message->senderId, $message->reference);
    }
}
