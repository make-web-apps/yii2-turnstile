<?php

declare(strict_types=1);

namespace makeweb\turnstile\tests;

use makeweb\turnstile\Turnstile;
use makeweb\turnstile\TurnstileWidget;
use yii\base\DynamicModel;
use yii\base\InvalidConfigException;
use yii\web\View;

final class TurnstileWidgetTest extends TestCase
{
    public function testRendersTheContainerAndTheHiddenInputOfTheAttribute(): void
    {
        $this->mockWebApplication();

        $html = TurnstileWidget::widget(['model' => $this->model(), 'attribute' => 'captcha']);

        $this->assertSame(
            '<input type="hidden" id="dynamicmodel-captcha" name="DynamicModel[captcha]" value="">'
            . '<div class="cf-turnstile" data-sitekey="site-key" data-language="pl-PL"></div>',
            $html,
        );
    }

    public function testRegistersTheScriptOnce(): void
    {
        $view = $this->mockWebApplication()->getView();
        $this->assertInstanceOf(View::class, $view);

        TurnstileWidget::widget(['name' => 'a']);
        TurnstileWidget::widget(['name' => 'b']);

        $files = $view->jsFiles[View::POS_HEAD];
        $this->assertSame(
            ['<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>'],
            array_values($files),
        );
    }

    public function testOptions(): void
    {
        $this->mockWebApplication();

        $html = TurnstileWidget::widget([
            'name' => 'captcha',
            'options' => ['id' => 'captcha-input'],
            'siteKey' => 'own-key',
            'theme' => 'dark',
            'size' => 'flexible',
            'language' => 'en',
            'action' => 'signup',
            'cData' => 'abc',
            'widgetOptions' => ['refresh-expired' => 'auto'],
            'containerOptions' => ['class' => 'my-captcha'],
        ]);

        $this->assertStringContainsString('<input type="hidden" id="captcha-input" name="captcha" value="">', $html);
        $this->assertStringContainsString(
            '<div class="my-captcha cf-turnstile" data-sitekey="own-key" data-theme="dark" data-size="flexible"'
            . ' data-language="en" data-action="signup" data-cdata="abc" data-refresh-expired="auto"></div>',
            $html,
        );
    }

    public function testWithoutASiteKeyItFails(): void
    {
        $this->mockWebApplication(['siteKey' => '']);

        $this->expectException(InvalidConfigException::class);
        TurnstileWidget::widget(['name' => 'captcha']);
    }

    public function testComponentCanBeGivenDirectly(): void
    {
        $this->mockWebApplication();

        $html = TurnstileWidget::widget([
            'name' => 'captcha',
            'turnstile' => new Turnstile(['siteKey' => 'other-key']),
        ]);

        $this->assertStringContainsString('data-sitekey="other-key"', $html);
    }

    private function model(): DynamicModel
    {
        return new DynamicModel(['captcha' => 'previous token']);
    }
}
