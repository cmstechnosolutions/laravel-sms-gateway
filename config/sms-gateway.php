<?php

return [

    // Where the gateway lives. Change it only to test against a copy of the gateway.
    'url' => env('SMS_GATEWAY_URL', 'https://sms.cmstechnosolutions.com'),

    // The API key (sk_live_...) from the gateway's Developers page.
    'key' => env('SMS_GATEWAY_KEY'),

    // The signing secret (ss_...) of a key made with "Require signed requests". Leave empty for a key without it.
    'signing_secret' => env('SMS_GATEWAY_SIGNING_SECRET'),

    // The approved sender ID used when a send does not name one (at most 11 characters).
    'sender_id' => env('SMS_GATEWAY_SENDER_ID'),

    // Delivery reports: the webhook secret from the gateway's Developers page. With none set, every report is refused.
    'webhook_secret' => env('SMS_GATEWAY_WEBHOOK_SECRET'),

    // Set a path (for example "sms-gateway/webhook") to get a ready-made route that checks each report and fires
    // CmsTechno\SmsGateway\Events\DeliveryReportReceived. Leave empty when the app has its own route.
    'webhook_path' => env('SMS_GATEWAY_WEBHOOK_PATH'),

    // A report signed longer ago than this many seconds is refused, so an old one cannot be sent again.
    'webhook_tolerance' => 300,

    // Seconds to wait for the gateway, and to connect to it.
    'timeout' => (int) env('SMS_GATEWAY_TIMEOUT', 15),
    'connect_timeout' => 5,

    // How many times a send is tried again when the gateway cannot be reached or answers with a server error.
    // Trying again is safe: every send carries a reference, and the gateway takes one reference once.
    'retries' => (int) env('SMS_GATEWAY_RETRIES', 1),

    // The wait between tries. Keep it over a second: a signed request is accepted once per second and body.
    'retry_pause_ms' => 1100,

];
