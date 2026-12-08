<?php

namespace CmsTechno\SmsGateway\Tests;

use CmsTechno\SmsGateway\Signature;
use CmsTechno\SmsGateway\SmsGateway;
use CmsTechno\SmsGateway\SmsGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

class ClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::createFromTimestamp(self::VECTOR_TIME));
        Http::preventStrayRequests();
        Sleep::fake();
    }

    /** @param  array<string, mixed>  $config */
    private function gateway(array $config = []): SmsGateway
    {
        return new SmsGateway([...config('sms-gateway'), ...$config]);
    }

    /** @param  array<string, mixed>  $more */
    private function accepted(array $more = []): array
    {
        return ['data' => [[
            'id' => '01JMESSAGE', 'to' => '+94771234567', 'sender_id' => 'CMSTECH', 'status' => 'queued', 'promotional' => false,
            'send_after' => null, 'segments' => 1, 'cost' => 1, 'encoding' => 'gsm7', 'error_code' => null,
            'client_reference' => 'vector-1', 'created_at' => '2026-12-06T08:00:00+00:00', 'delivered_at' => null, ...$more,
        ]], 'rejected' => []];
    }

    public function test_a_send_is_posted_with_the_key_and_the_signature_of_the_exact_body(): void
    {
        Http::fake(['gateway.test/*' => Http::response($this->accepted(), 202)]);

        $message = $this->gateway()->send('+94771234567', 'Hello', reference: 'vector-1');

        $this->assertSame(['01JMESSAGE', '+94771234567', 'queued', 'vector-1', 1], [$message->id, $message->to, $message->status, $message->reference, $message->cost]);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://gateway.test/api/v1/messages'
            && $request->hasHeader('Authorization', 'Bearer sk_test_key')
            && $request->body() === self::VECTOR_BODY
            && $request->hasHeader(Signature::REQUEST_HEADER, self::VECTOR_REQUEST_SIGNATURE));
    }

    public function test_sinhala_text_is_signed_as_it_is_sent(): void
    {
        Http::fake(['*' => Http::response($this->accepted(), 202)]);

        $this->gateway()->send('+94771234567', 'ආයුබෝවන් / hello', reference: 'si-1');

        Http::assertSent(function (Request $request): bool {
            $this->assertStringContainsString('ආයුබෝවන් / hello', $request->body());

            return $request->hasHeader(Signature::REQUEST_HEADER, Signature::forRequest(self::SIGNING_SECRET, self::VECTOR_TIME, 'POST', '/api/v1/messages', $request->body()));
        });
    }

    public function test_a_send_without_a_reference_is_given_one_and_a_key_without_a_secret_is_not_signed(): void
    {
        Http::fake(['*' => Http::response($this->accepted(), 202)]);

        $this->gateway(['signing_secret' => null])->send('+94771234567', 'Hello', 'OTHERID');

        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader(Signature::REQUEST_HEADER)
            && $request['sender_id'] === 'OTHERID'
            && str_starts_with((string) $request['client_reference'], 'ref-')
            && strlen((string) $request['client_reference']) <= 64);
    }

    public function test_the_gateways_refusal_becomes_an_exception_with_its_code(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['error' => ['code' => 'insufficient_credits', 'message' => 'Not enough credits to send this message.']], 402)
            ->push(['error' => ['code' => 'bad_signature', 'message' => 'The request signature is not right.']], 401)
            ->push(['message' => 'The body field is required.', 'errors' => ['body' => ['The body field is required.']]], 422)
            ->push('', 429)]);

        $refused = function (): SmsGatewayException {
            try {
                $this->gateway()->send('+94771234567', 'Hello');
            } catch (SmsGatewayException $e) {
                return $e;
            }

            $this->fail('Nothing was thrown.');
        };

        $this->assertSame(['insufficient_credits', 402, 'Not enough credits to send this message.'], [($e = $refused())->errorCode, $e->status, $e->getMessage()]);
        $this->assertFalse($e->isTemporary());
        $this->assertSame(['bad_signature', 401], [($e = $refused())->errorCode, $e->status]);
        $this->assertSame(['invalid_request', 'The body field is required.'], [($e = $refused())->errorCode, $e->getMessage()]);
        $this->assertSame('too_many_requests', ($e = $refused())->errorCode);
        $this->assertTrue($e->isTemporary());
    }

    public function test_a_send_is_tried_again_with_the_same_reference_when_the_gateway_is_down(): void
    {
        Http::fake(['*' => Http::sequence()->pushStatus(503)->push($this->accepted(), 202)]);

        $message = $this->gateway()->send('+94771234567', 'Hello', reference: 'vector-1');

        $this->assertSame('01JMESSAGE', $message->id);
        Http::assertSentCount(2);
        $this->assertSame(['vector-1', 'vector-1'], Http::recorded()->map(fn (array $pair) => $pair[0]['client_reference'])->all());
        Sleep::assertSleptTimes(1);
    }

    public function test_a_gateway_that_cannot_be_reached_is_reported_after_the_last_try(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));

        try {
            $this->gateway(['retries' => 2])->send('+94771234567', 'Hello');
            $this->fail('Nothing was thrown.');
        } catch (SmsGatewayException $e) {
            $this->assertSame('connection_failed', $e->errorCode);
            $this->assertTrue($e->isTemporary());
            Sleep::assertSleptTimes(2);
        }
    }

    public function test_a_server_error_is_reported_as_it_is_when_no_tries_are_left(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        try {
            $this->gateway(['retries' => 0])->send('+94771234567', 'Hello');
            $this->fail('Nothing was thrown.');
        } catch (SmsGatewayException $e) {
            $this->assertSame(['gateway_error', 500], [$e->errorCode, $e->status]);
        }
    }

    public function test_nothing_is_called_without_a_key_or_a_sender_id(): void
    {
        Http::fake();

        foreach ([['key' => null], ['sender_id' => null]] as $missing) {
            try {
                $this->gateway($missing)->send('+94771234567', 'Hello');
                $this->fail('Nothing was thrown.');
            } catch (SmsGatewayException $e) {
                $this->assertSame('not_configured', $e->errorCode);
            }
        }

        Http::assertNothingSent();
    }

    public function test_many_numbers_go_in_one_request_and_the_refused_ones_are_listed(): void
    {
        Http::fake(['*' => Http::response([
            'data' => [$this->accepted(['client_reference' => 'offer-1'])['data'][0]],
            'rejected' => [['to' => '12', 'error' => ['code' => 'invalid_number', 'message' => 'The destination number is not a valid phone number.']]],
        ], 202)]);

        $result = $this->gateway()->sendMany(['+94771234567', '12'], 'Offer', reference: 'offer');

        $this->assertFalse($result->allSent());
        $this->assertSame('offer-1', $result->sent[0]->reference);
        $this->assertSame([['to' => '12', 'code' => 'invalid_number', 'message' => 'The destination number is not a valid phone number.']], $result->rejected);
        Http::assertSent(fn (Request $request): bool => $request['to'] === ['+94771234567', '12'] && $request['client_reference'] === 'offer');
    }

    public function test_a_message_and_the_balance_are_read_with_signed_gets(): void
    {
        Http::fake([
            'gateway.test/api/v1/balance' => Http::response(['data' => ['balance' => 420]]),
            'gateway.test/api/v1/messages/*' => Http::response(['data' => $this->accepted(['status' => 'delivered', 'delivered_at' => '2026-12-06T08:01:00+00:00'])['data'][0]]),
        ]);

        $this->assertSame(420, $this->gateway()->balance());
        $this->assertTrue($this->gateway()->message('01JMESSAGE')->isDelivered());

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === 'https://gateway.test/api/v1/balance'
            && $request->body() === ''
            && $request->hasHeader(Signature::REQUEST_HEADER, self::VECTOR_GET_SIGNATURE));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://gateway.test/api/v1/messages/01JMESSAGE'
            && $request->hasHeader(Signature::REQUEST_HEADER, Signature::forRequest(self::SIGNING_SECRET, self::VECTOR_TIME, 'GET', '/api/v1/messages/01JMESSAGE', '')));
    }
}
