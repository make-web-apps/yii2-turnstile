<?php

declare(strict_types=1);

namespace makeweb\turnstile;

/**
 * Answer of the siteverify endpoint.
 *
 * Error codes are the ones of Cloudflare (`missing-input-response`, `invalid-input-response`, `timeout-or-duplicate`,
 * ...) plus {@see self::ERROR_REQUEST_FAILED} and {@see self::ERROR_INVALID_ANSWER} when Cloudflare could not be asked.
 */
final class VerificationResult
{
    /** Cloudflare could not be reached or answered with a non-200 status */
    public const ERROR_REQUEST_FAILED = 'request-failed';

    /** the answer of Cloudflare was not the expected JSON */
    public const ERROR_INVALID_ANSWER = 'invalid-answer';

    /**
     * @param list<string> $errorCodes
     */
    public function __construct(
        public readonly bool $success,
        public readonly array $errorCodes = [],
        public readonly ?string $hostname = null,
        public readonly ?string $action = null,
        public readonly ?string $cdata = null,
        public readonly ?string $challengeTs = null,
    ) {
    }

    public static function failure(string $errorCode): self
    {
        return new self(false, [$errorCode]);
    }

    /**
     * @param array<mixed> $data decoded JSON answer of siteverify
     */
    public static function fromResponse(array $data): self
    {
        $string = static fn (string $key): ?string => isset($data[$key]) && is_string($data[$key]) ? $data[$key] : null;
        $errorCodes = isset($data['error-codes']) && is_array($data['error-codes'])
            ? array_values(array_filter($data['error-codes'], 'is_string'))
            : [];

        return new self(
            ($data['success'] ?? false) === true,
            $errorCodes,
            $string('hostname'),
            $string('action'),
            $string('cdata'),
            $string('challenge_ts'),
        );
    }
}
