<?php

declare(strict_types=1);

namespace makeweb\turnstile\tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use makeweb\turnstile\VerificationResult;
use makeweb\turnstile\Verifier;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class VerifierTest extends TestCase
{
    private ?RecordingClient $client = null;

    public function testValidTokenIsVerifiedWithTheSecretInTheBody(): void
    {
        $result = $this->verifier(new Response(200, [], json_encode([
            'success' => true,
            'challenge_ts' => '2026-10-02T10:00:00.000Z',
            'hostname' => 'example.com',
            'error-codes' => [],
            'action' => 'signup',
            'cdata' => 'abc',
        ], JSON_THROW_ON_ERROR)))->verify('token', '203.0.113.5', '6b1f8a54-3c1e-4b0e-9f3a-2f1e5c8d7a90');

        $this->assertTrue($result->success);
        $this->assertSame('example.com', $result->hostname);
        $this->assertSame('signup', $result->action);
        $this->assertSame('abc', $result->cdata);
        $this->assertSame('2026-10-02T10:00:00.000Z', $result->challengeTs);

        $request = $this->sent()[0];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame(Verifier::VERIFY_URL, (string) $request->getUri());
        $this->assertSame('application/x-www-form-urlencoded', $request->getHeaderLine('Content-Type'));
        parse_str((string) $request->getBody(), $body);
        $this->assertSame([
            'secret' => 'secret',
            'response' => 'token',
            'remoteip' => '203.0.113.5',
            'idempotency_key' => '6b1f8a54-3c1e-4b0e-9f3a-2f1e5c8d7a90',
        ], $body);
    }

    public function testOptionalFieldsAreNotSent(): void
    {
        $this->verifier(new Response(200, [], '{"success": true}'))->verify('token');

        parse_str((string) $this->sent()[0]->getBody(), $body);
        $this->assertSame(['secret' => 'secret', 'response' => 'token'], $body);
    }

    public function testRejectedTokenFailsWithTheErrorCodes(): void
    {
        $result = $this->verifier(new Response(200, [], '{"success": false, "error-codes": ["timeout-or-duplicate"]}'))
            ->verify('token');

        $this->assertFalse($result->success);
        $this->assertSame(['timeout-or-duplicate'], $result->errorCodes);
    }

    public function testUnreachableCloudflareFailsClosed(): void
    {
        $result = $this->verifier(new ConnectException('timeout', new Request('POST', Verifier::VERIFY_URL)))->verify('token');

        $this->assertFalse($result->success);
        $this->assertSame([VerificationResult::ERROR_REQUEST_FAILED], $result->errorCodes);
    }

    public function testNon200AnswerFailsClosed(): void
    {
        $result = $this->verifier(new Response(500, [], '{"success": true}'))->verify('token');

        $this->assertFalse($result->success);
        $this->assertSame([VerificationResult::ERROR_REQUEST_FAILED], $result->errorCodes);
    }

    public function testInvalidAnswerFailsClosed(): void
    {
        foreach (['not json', '"success"', 'true'] as $body) {
            $result = $this->verifier(new Response(200, [], $body))->verify('token');
            $this->assertFalse($result->success, $body);
            $this->assertSame([VerificationResult::ERROR_INVALID_ANSWER], $result->errorCodes, $body);
        }
    }

    public function testSuccessMustBeTrueNotTruthy(): void
    {
        $this->assertFalse($this->verifier(new Response(200, [], '{"success": "true"}'))->verify('token')->success);
        $this->assertFalse($this->verifier(new Response(200, [], '{"success": 1}'))->verify('token')->success);
    }

    public function testInvalidInputIsNotSentAtAll(): void
    {
        foreach ([
            'missing-input-response' => ['', 'secret'],
            'invalid-input-response' => [str_repeat('x', Verifier::MAX_TOKEN_LENGTH + 1), 'secret'],
            'missing-input-secret' => ['token', ''],
        ] as $errorCode => [$token, $secret]) {
            $result = $this->verifier(new Response(200, [], '{"success": true}'), $secret)->verify($token);
            $this->assertSame([$errorCode], $result->errorCodes);
            $this->assertSame([], $this->sent(), $errorCode);
        }
        $this->assertTrue($this->verifier(new Response(200, [], '{"success": true}'))->verify(str_repeat('x', Verifier::MAX_TOKEN_LENGTH))->success);
    }

    public function testDefaultClientIsGuzzle(): void
    {
        $verifier = new Verifier('secret');

        $client = (new \ReflectionProperty($verifier, 'client'))->getValue($verifier);
        $this->assertInstanceOf(Client::class, $client);
    }

    private function verifier(ResponseInterface|\Throwable $answer, string $secret = 'secret'): Verifier
    {
        $this->client = new RecordingClient($answer);
        $factory = new HttpFactory();
        return new Verifier($secret, $this->client, $factory, $factory);
    }

    /**
     * @return list<RequestInterface>
     */
    private function sent(): array
    {
        return $this->client->sent ?? [];
    }
}
