<?php

use CmsTechno\SmsGateway\Http\VerifyWebhook;
use CmsTechno\SmsGateway\Http\WebhookController;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

$path = trim((string) config('sms-gateway.webhook_path'), '/');

if ($path !== '') {
    // Outside the "web" group on purpose: no session and no CSRF token. The signature is what lets a report in.
    Route::post($path, WebhookController::class)
        ->middleware([ThrottleRequests::class.':600,1', VerifyWebhook::class])
        ->name('sms-gateway.webhook');
}
