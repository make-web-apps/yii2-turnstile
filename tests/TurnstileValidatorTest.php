<?php

declare(strict_types=1);

namespace makeweb\turnstile\tests;

use makeweb\turnstile\testing\FakeVerifier;
use makeweb\turnstile\Turnstile;
use makeweb\turnstile\TurnstileValidator;
use makeweb\turnstile\VerificationResult;
use makeweb\turnstile\VerifierInterface;
use Yii;
use yii\base\DynamicModel;

final class TurnstileValidatorTest extends TestCase
{
    public function testValidTokenInTheAttributePasses(): void
    {
        $this->mockWebApplication();

        $this->assertTrue($this->validate(FakeVerifier::VALID_TOKEN));
    }

    public function testInvalidOrMissingTokenFails(): void
    {
        $this->mockWebApplication();

        $model = $this->model('wrong');
        $this->assertFalse($model->validate());
        $this->assertSame('Kod weryfikacyjny jest nieprawidłowy.', $model->getFirstError('captcha'));
        $this->assertFalse($this->validate(''));
        $this->assertFalse($this->validate(null));
    }

    public function testTokenFromTheWidgetFieldIsUsedWhenTheAttributeIsEmpty(): void
    {
        $this->mockWebApplication()->getRequest()->setBodyParams(['cf-turnstile-response' => FakeVerifier::VALID_TOKEN]);

        $this->assertTrue($this->validate(''));
    }

    public function testAjaxRequestsAreCheckedToo(): void
    {
        $request = $this->mockWebApplication()->getRequest();
        $request->getHeaders()->set('X-Requested-With', 'XMLHttpRequest');

        $this->assertTrue($request->getIsAjax());
        $this->assertFalse($this->validate('wrong'));
    }

    public function testTheIpOfTheVisitorIsPassedOn(): void
    {
        $this->mockWebApplication();
        $_SERVER['REMOTE_ADDR'] = '203.0.113.5';
        try {
            $this->validate(FakeVerifier::VALID_TOKEN);
            $this->validate(FakeVerifier::VALID_TOKEN, ['sendRemoteIp' => false]);
        } finally {
            unset($_SERVER['REMOTE_ADDR']);
        }

        $verified = $this->fake()->verified;
        $this->assertSame('203.0.113.5', $verified[0]['remoteIp']);
        $this->assertNull($verified[1]['remoteIp']);
    }

    public function testTheTokenIsVerifiedOncePerValidator(): void
    {
        $this->mockWebApplication();
        $model = $this->model(FakeVerifier::VALID_TOKEN);

        $this->assertTrue($model->validate());
        $this->assertTrue($model->validate());
        $this->assertCount(1, $this->fake()->verified);
    }

    public function testHostnameAndActionAreChecked(): void
    {
        $this->mockWebApplication(['verifier' => new FakeVerifier('example.com', 'signup')]);

        $this->assertTrue($this->validate(FakeVerifier::VALID_TOKEN, ['hostname' => 'example.com', 'action' => 'signup']));
        $this->assertTrue($this->validate(FakeVerifier::VALID_TOKEN, ['hostname' => ['www.example.com', 'example.com']]));
        $this->assertFalse($this->validate(FakeVerifier::VALID_TOKEN, ['hostname' => 'evil.example']));
        $this->assertFalse($this->validate(FakeVerifier::VALID_TOKEN, ['action' => 'login']));
    }

    public function testFailedVerificationFails(): void
    {
        $this->mockWebApplication(['verifier' => new class () implements VerifierInterface {
            public function verify(string $token, ?string $remoteIp = null, ?string $idempotencyKey = null): VerificationResult
            {
                return VerificationResult::failure(VerificationResult::ERROR_REQUEST_FAILED);
            }
        }]);

        $this->assertFalse($this->validate('token'));
    }

    public function testCustomMessage(): void
    {
        $this->mockWebApplication();

        $model = $this->model('wrong', ['message' => 'Confirm that you are not a robot.']);
        $model->validate();
        $this->assertSame('Confirm that you are not a robot.', $model->getFirstError('captcha'));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function validate(?string $token, array $options = []): bool
    {
        return $this->model($token, $options)->validate();
    }

    /**
     * @param array<string, mixed> $options
     */
    private function model(?string $token, array $options = []): DynamicModel
    {
        $model = new DynamicModel();
        $model->defineAttribute('captcha', $token);
        $model->addRule('captcha', TurnstileValidator::class, $options);
        return $model;
    }

    private function fake(): FakeVerifier
    {
        $turnstile = Yii::$app?->get('turnstile');
        $this->assertInstanceOf(Turnstile::class, $turnstile);
        $verifier = $turnstile->getVerifier();
        $this->assertInstanceOf(FakeVerifier::class, $verifier);
        return $verifier;
    }
}
