<?php

declare(strict_types=1);

namespace makeweb\turnstile;

use Yii;
use yii\di\Instance;
use yii\validators\Validator;
use yii\web\Request;

/**
 * Checks the Turnstile token of a form on the server.
 *
 * ```php
 * public function rules(): array
 * {
 *     return [
 *         ['captcha', \makeweb\turnstile\TurnstileValidator::class],
 *     ];
 * }
 * ```
 *
 * The token is the value of the attribute or, when it is empty, the field `cf-turnstile-response` of the request
 * (where the Cloudflare script puts it). A token is valid once, so the result is remembered per token: validating
 * the model again in the same request does not ask Cloudflare twice (which would fail with `timeout-or-duplicate`).
 *
 * There is no bypass for AJAX or any other kind of request.
 */
class TurnstileValidator extends Validator
{
    /** @var Turnstile|array<string, mixed>|string component with the verifier */
    public Turnstile|array|string $turnstile = 'turnstile';

    /** request field with the token, used when the attribute is empty */
    public string $responseField = 'cf-turnstile-response';

    /** @var string|list<string>|null hostname(s) the widget must have been solved on; null - not checked */
    public string|array|null $hostname = null;

    /** action the widget must have been rendered with ({@see TurnstileWidget::$action}); null - not checked */
    public ?string $action = null;

    /** whether to pass the IP address of the visitor to Cloudflare */
    public bool $sendRemoteIp = true;

    /** @var bool the token is always checked, also when the attribute is empty */
    public $skipOnEmpty = false;

    /** @var array<string, VerificationResult> */
    private array $results = [];

    public function init(): void
    {
        parent::init();
        $this->message ??= Yii::t('yii', 'The verification code is incorrect.');
    }

    /**
     * @return array{string, array<string, mixed>}|null
     */
    protected function validateValue($value): ?array
    {
        $token = is_string($value) && $value !== '' ? $value : $this->tokenFromRequest();
        $result = $this->results[$token] ??= $this->verifier()->verify(
            $token,
            $this->sendRemoteIp ? $this->remoteIp() : null,
        );

        return $this->accepts($result) ? null : [(string) $this->message, []];
    }

    private function accepts(VerificationResult $result): bool
    {
        if (!$result->success) {
            return false;
        }
        if ($this->hostname !== null && !in_array($result->hostname, (array) $this->hostname, true)) {
            return false;
        }
        return $this->action === null || $result->action === $this->action;
    }

    private function verifier(): VerifierInterface
    {
        $turnstile = Instance::ensure($this->turnstile, Turnstile::class);
        $this->turnstile = $turnstile;
        return $turnstile->getVerifier();
    }

    private function tokenFromRequest(): string
    {
        $request = Yii::$app?->getRequest();
        if (!$request instanceof Request) {
            return '';
        }
        $token = $request->post($this->responseField);
        return is_string($token) ? $token : '';
    }

    private function remoteIp(): ?string
    {
        $request = Yii::$app?->getRequest();
        return $request instanceof Request ? $request->getUserIP() : null;
    }
}
