<?php

declare(strict_types=1);

namespace makeweb\turnstile\testing;

use makeweb\turnstile\VerificationResult;
use makeweb\turnstile\VerifierInterface;

/**
 * Verifier for the tests of an application: no requests to Cloudflare, only {@see self::VALID_TOKEN} passes (the
 * dummy token of the Cloudflare test site keys). Records the verified tokens in {@see $verified}.
 *
 * ```php
 * 'components' => [
 *     'turnstile' => ['verifier' => \makeweb\turnstile\testing\FakeVerifier::class],
 * ],
 * ```
 */
class FakeVerifier implements VerifierInterface
{
    public const VALID_TOKEN = TestKeys::DUMMY_TOKEN;

    /** @var list<array{token: string, remoteIp: string|null, idempotencyKey: string|null}> */
    public array $verified = [];

    public function __construct(
        private readonly ?string $hostname = 'localhost',
        private readonly ?string $action = null,
    ) {
    }

    public function verify(string $token, ?string $remoteIp = null, ?string $idempotencyKey = null): VerificationResult
    {
        $this->verified[] = ['token' => $token, 'remoteIp' => $remoteIp, 'idempotencyKey' => $idempotencyKey];
        if ($token !== self::VALID_TOKEN) {
            return VerificationResult::failure($token === '' ? 'missing-input-response' : 'invalid-input-response');
        }
        return new VerificationResult(true, [], $this->hostname, $this->action);
    }
}
