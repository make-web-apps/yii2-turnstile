<?php

declare(strict_types=1);

namespace makeweb\turnstile\tests;

use makeweb\turnstile\testing\FakeVerifier;
use makeweb\turnstile\testing\TestKeys;
use makeweb\turnstile\Turnstile;
use makeweb\turnstile\Verifier;

final class TurnstileTest extends TestCase
{
    public function testDefaultVerifierUsesTheSecret(): void
    {
        $turnstile = new Turnstile(['secret' => TestKeys::SECRET_PASSES]);

        $verifier = $turnstile->getVerifier();
        $this->assertInstanceOf(Verifier::class, $verifier);
        $this->assertSame(TestKeys::SECRET_PASSES, (new \ReflectionProperty($verifier, 'secret'))->getValue($verifier));
        $this->assertSame($verifier, $turnstile->verifier);
    }

    public function testVerifierFromAClassOrAnInstance(): void
    {
        $this->assertInstanceOf(FakeVerifier::class, (new Turnstile(['verifier' => FakeVerifier::class]))->getVerifier());

        $fake = new FakeVerifier();
        $this->assertSame($fake, (new Turnstile(['verifier' => $fake]))->getVerifier());
    }

    public function testVerifierFromAFactoryIsCreatedOnce(): void
    {
        $calls = 0;
        $turnstile = new Turnstile(['verifier' => function () use (&$calls): FakeVerifier {
            $calls++;
            return new FakeVerifier();
        }]);

        $this->assertSame($turnstile->getVerifier(), $turnstile->getVerifier());
        $this->assertSame(1, $calls);
    }

    public function testFakeVerifierAcceptsOnlyTheDummyToken(): void
    {
        $fake = new FakeVerifier();

        $this->assertTrue($fake->verify(TestKeys::DUMMY_TOKEN)->success);
        $this->assertSame(['invalid-input-response'], $fake->verify('real-token')->errorCodes);
        $this->assertSame(['missing-input-response'], $fake->verify('')->errorCodes);
    }
}
