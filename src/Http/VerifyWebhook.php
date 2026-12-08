<?php

namespace CmsTechno\SmsGateway\Http;

use Closure;
use CmsTechno\SmsGateway\Signature;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a delivery report through only when the gateway signed it, with the app's webhook secret, in the last few
 * minutes. With no secret set, every report is refused.
 */
class VerifyWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        $valid = Signature::webhookIsValid(
            $request->getContent(),
            $request->headers->get(Signature::WEBHOOK_HEADER),
            (string) config('sms-gateway.webhook_secret'),
            (int) config('sms-gateway.webhook_tolerance', 300),
        );

        return $valid ? $next($request) : response('Forbidden', 403);
    }
}
