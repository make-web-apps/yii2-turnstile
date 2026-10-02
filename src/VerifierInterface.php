<?php

declare(strict_types=1);

namespace makeweb\turnstile;

/**
 * Server-side check of a Turnstile token (the `cf-turnstile-response` field of the form).
 *
 * Implementations must fail closed: an unreachable or invalid answer of the provider is a failed result, never an
 * exception. Replace it in tests with {@see testing\FakeVerifier}.
 */
interface VerifierInterface
{
    /**
     * @param string $token the token posted by the widget
     * @param string|null $remoteIp IP address of the visitor, passed on to Cloudflare
     * @param string|null $idempotencyKey UUID that allows the same token to be verified again (retries)
     */
    public function verify(string $token, ?string $remoteIp = null, ?string $idempotencyKey = null): VerificationResult;
}
