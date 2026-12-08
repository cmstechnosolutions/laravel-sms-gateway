<?php

namespace CmsTechno\SmsGateway\Events;

use CmsTechno\SmsGateway\DeliveryReport;

/** Fired by the ready-made webhook route for every delivery report whose signature was right. */
class DeliveryReportReceived
{
    public function __construct(public readonly DeliveryReport $report) {}
}
