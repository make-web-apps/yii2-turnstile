<?php

declare(strict_types=1);

namespace makeweb\turnstile;

use yii\base\Component;
use yii\di\Instance;

/**
 * Application component with the keys of a Turnstile widget, used by {@see TurnstileWidget} and
 * {@see TurnstileValidator}.
 *
 * ```php
 * 'components' => [
 *     'turnstile' => [
 *         'class' => \makeweb\turnstile\Turnstile::class,
 *         'siteKey' => getenv('TURNSTILE_SITE_KEY'),
 *         'secret' => getenv('TURNSTILE_SECRET'),
 *     ],
 * ],
 * ```
 *
 * In tests: `'verifier' => \makeweb\turnstile\testing\FakeVerifier::class`.
 *
 * @property VerifierInterface $verifier verifier of the tokens (set: an instance, a factory, a configuration array or
 * a class / container id; default - {@see Verifier} with {@see $secret} and Guzzle)
 */
class Turnstile extends Component
{
    /** script of the widget (implicit rendering) */
    public const SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';

    /** public site key of the widget */
    public string $siteKey = '';

    /** secret key of the widget - keep it out of the code (environment, secrets) */
    public string $secret = '';

    /** @var VerifierInterface|\Closure(): VerifierInterface|array<string, mixed>|string|null */
    private VerifierInterface|\Closure|array|string|null $verifierConfig = null;

    private ?VerifierInterface $verifierInstance = null;

    public function getVerifier(): VerifierInterface
    {
        if ($this->verifierInstance === null) {
            $config = $this->verifierConfig;
            $this->verifierInstance = match (true) {
                $config === null => new Verifier($this->secret),
                $config instanceof \Closure => Instance::ensure($config(), VerifierInterface::class),
                default => Instance::ensure($config, VerifierInterface::class),
            };
        }
        return $this->verifierInstance;
    }

    /**
     * @param VerifierInterface|\Closure(): VerifierInterface|array<string, mixed>|string|null $verifier verifier of
     * the tokens: an instance, a factory, a configuration array or a class / container id; null - {@see Verifier}
     * with {@see $secret} and Guzzle
     */
    public function setVerifier(VerifierInterface|\Closure|array|string|null $verifier): void
    {
        $this->verifierConfig = $verifier;
        $this->verifierInstance = null;
    }
}
