<?php

namespace CmsTechno\SmsGateway\Tests;

use CmsTechno\SmsGateway\SmsGatewayServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    /** The same fixed values as the gateway's own tests/Unit/SignatureVectorTest.php: the two must agree. */
    public const SIGNING_SECRET = 'ss_test_vector_secret';

    public const WEBHOOK_SECRET = 'whsec_test_vector';

    public const VECTOR_TIME = 1765000000;

    public const VECTOR_BODY = '{"to":"+94771234567","body":"Hello","sender_id":"CMSTECH","client_reference":"vector-1"}';

    public const VECTOR_REQUEST_SIGNATURE = 't=1765000000,v1=915a89a07d58b7223dc2a8822d06e254821b8db8e9d74585ca9e8e4879fbc3e2';

    public const VECTOR_GET_SIGNATURE = 't=1765000000,v1=84f083f3f54b77b986fbd2e2f6671a01197d214e020f3301999a193581ce577d';

    public const VECTOR_WEBHOOK_PAYLOAD = '{"id":"01JVECTOR","to":"+94771234567","status":"delivered","error_code":null,"client_reference":"vector-1","delivered_at":"2026-12-06T08:00:00+00:00"}';

    public const VECTOR_WEBHOOK_SIGNATURE = 't=1765000000,v1=742d093944cd6ce47ce288893b8f6c95898f47d7dfe02dd5dbb634a654ce62ea';

    protected function getPackageProviders($app): array
    {
        return [SmsGatewayServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('sms-gateway', [
            'url' => 'https://gateway.test',
            'key' => 'sk_test_key',
            'signing_secret' => self::SIGNING_SECRET,
            'sender_id' => 'CMSTECH',
            'webhook_secret' => self::WEBHOOK_SECRET,
            'webhook_path' => 'sms-gateway/webhook',
            'retry_pause_ms' => 0,
        ]);
    }
}
