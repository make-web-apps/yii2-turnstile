<?php

declare(strict_types=1);

namespace makeweb\turnstile;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Yii;
use yii\base\InvalidConfigException;

/**
 * Verifies tokens with the Cloudflare siteverify endpoint over any PSR-18 client.
 *
 * - The secret goes in the POST body, never in the URL.
 * - Fails closed: network errors, non-200 answers and invalid JSON give a failed result (logged), never an exception.
 * - Empty or too long tokens (over 2048 characters) and a missing secret fail without a request.
 *
 * Without a client and factories, Guzzle is used (`guzzlehttp/guzzle` ^7.4) with a 10 second timeout.
 */
final class Verifier implements VerifierInterface
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** longest valid token (Cloudflare) */
    public const MAX_TOKEN_LENGTH = 2048;

    private readonly ClientInterface $client;
    private readonly RequestFactoryInterface $requestFactory;
    private readonly StreamFactoryInterface $streamFactory;

    /**
     * @throws InvalidConfigException when no client or factory is given and Guzzle is not installed
     */
    public function __construct(
        private readonly string $secret,
        ?ClientInterface $client = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        if ($client === null || $requestFactory === null || $streamFactory === null) {
            if (!class_exists(\GuzzleHttp\Client::class) || !class_exists(\GuzzleHttp\Psr7\HttpFactory::class)) {
                throw new InvalidConfigException(
                    'Install guzzlehttp/guzzle (^7.4) or pass a PSR-18 client and PSR-17 request and stream factories.'
                );
            }
            $factory = new \GuzzleHttp\Psr7\HttpFactory();
            $client ??= new \GuzzleHttp\Client(['timeout' => 10, 'connect_timeout' => 5]);
            $requestFactory ??= $factory;
            $streamFactory ??= $factory;
        }
        $this->client = $client;
        $this->requestFactory = $requestFactory;
        $this->streamFactory = $streamFactory;
    }

    public function verify(string $token, ?string $remoteIp = null, ?string $idempotencyKey = null): VerificationResult
    {
        if ($token === '') {
            return VerificationResult::failure('missing-input-response');
        }
        if (strlen($token) > self::MAX_TOKEN_LENGTH) {
            return VerificationResult::failure('invalid-input-response');
        }
        if ($this->secret === '') {
            return VerificationResult::failure('missing-input-secret');
        }

        $body = http_build_query(array_filter([
            'secret' => $this->secret,
            'response' => $token,
            'remoteip' => $remoteIp,
            'idempotency_key' => $idempotencyKey,
        ], static fn (?string $value): bool => $value !== null && $value !== ''));

        try {
            $request = $this->requestFactory->createRequest('POST', self::VERIFY_URL)
                ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
                ->withHeader('Accept', 'application/json')
                ->withBody($this->streamFactory->createStream($body));
            $response = $this->client->sendRequest($request);
        } catch (\Throwable $e) {
            Yii::error('Turnstile siteverify request failed: ' . $e->getMessage(), __METHOD__);
            return VerificationResult::failure(VerificationResult::ERROR_REQUEST_FAILED);
        }

        if ($response->getStatusCode() !== 200) {
            Yii::error('Turnstile siteverify answered HTTP ' . $response->getStatusCode(), __METHOD__);
            return VerificationResult::failure(VerificationResult::ERROR_REQUEST_FAILED);
        }

        try {
            $data = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            Yii::error('Turnstile siteverify answer is not JSON: ' . $e->getMessage(), __METHOD__);
            return VerificationResult::failure(VerificationResult::ERROR_INVALID_ANSWER);
        }
        if (!is_array($data)) {
            Yii::error('Turnstile siteverify answer is not a JSON object', __METHOD__);
            return VerificationResult::failure(VerificationResult::ERROR_INVALID_ANSWER);
        }

        return VerificationResult::fromResponse($data);
    }
}
