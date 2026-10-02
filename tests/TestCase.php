<?php

declare(strict_types=1);

namespace makeweb\turnstile\tests;

use makeweb\turnstile\testing\FakeVerifier;
use makeweb\turnstile\Turnstile;
use Yii;
use yii\web\Application;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        Yii::$app = null;
        Yii::$container = new \yii\di\Container();
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $turnstile configuration of the turnstile component
     */
    protected function mockWebApplication(array $turnstile = []): Application
    {
        return new Application([
            'id' => 'test',
            'basePath' => __DIR__,
            'vendorPath' => dirname(__DIR__) . '/vendor',
            'language' => 'pl-PL',
            'aliases' => ['@webroot' => __DIR__, '@web' => '/'],
            'components' => [
                'request' => [
                    'cookieValidationKey' => 'test',
                    'scriptFile' => __DIR__ . '/index.php',
                    'scriptUrl' => '/index.php',
                    'url' => '/',
                ],
                'turnstile' => $turnstile + [
                    'class' => Turnstile::class,
                    'siteKey' => 'site-key',
                    'verifier' => FakeVerifier::class,
                ],
            ],
        ]);
    }
}
