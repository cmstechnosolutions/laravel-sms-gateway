<?php

namespace CmsTechno\SmsGateway\Http;

use CmsTechno\SmsGateway\DeliveryReport;
use CmsTechno\SmsGateway\Events\DeliveryReportReceived;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The ready-made delivery report route: turns a checked report into an event the app listens for. */
class WebhookController
{
    public function __invoke(Request $request): Response
    {
        // Read from the signed body alone: whatever is in the address was signed by nobody.
        $report = DeliveryReport::fromPayload($request->getContent());

        if ($report->id === '' || $report->status === '') {
            return response('Unprocessable', 422);
        }

        event(new DeliveryReportReceived($report));

        return response()->noContent();
    }
}
