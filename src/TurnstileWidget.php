<?php

declare(strict_types=1);

namespace makeweb\turnstile;

use Yii;
use yii\base\InvalidConfigException;
use yii\di\Instance;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\InputWidget;

/**
 * Turnstile widget in a form field.
 *
 * ```php
 * <?= $form->field($model, 'captcha')->widget(\makeweb\turnstile\TurnstileWidget::class) ?>
 * ```
 *
 * Renders the widget container and an empty hidden input of the attribute (ActiveForm needs it for the id and the
 * error state). The Cloudflare script adds the field `cf-turnstile-response` with the token to the form; the
 * {@see TurnstileValidator} of the attribute reads it from there.
 *
 * Options not covered by the properties go to {@see $widgetOptions} as data attributes, e.g.
 * `['refresh-expired' => 'auto', 'appearance' => 'interaction-only']`.
 */
class TurnstileWidget extends InputWidget
{
    /** @var Turnstile|array<string, mixed>|string component with the site key (when {@see $siteKey} is not set) */
    public Turnstile|array|string $turnstile = 'turnstile';

    /** site key; null - the one of the component */
    public ?string $siteKey = null;

    /** `auto` (default of Cloudflare), `light` or `dark` */
    public ?string $theme = null;

    /** `normal`, `flexible` or `compact` */
    public ?string $size = null;

    /** language of the widget (e.g. `pl`, `en-US`, `auto`); null - the language of the application */
    public ?string $language = null;

    /** action name returned by siteverify, can be checked by {@see TurnstileValidator::$action} */
    public ?string $action = null;

    /** customer data returned by siteverify */
    public ?string $cData = null;

    /** @var array<string, string> further `data-*` attributes of the widget (without the `data-` prefix) */
    public array $widgetOptions = [];

    /** @var array<string, mixed> HTML attributes of the widget container */
    public array $containerOptions = [];

    public function run(): string
    {
        $siteKey = $this->siteKey ?? Instance::ensure($this->turnstile, Turnstile::class)->siteKey;
        if ($siteKey === '') {
            throw new InvalidConfigException('The Turnstile site key is not set.');
        }

        $this->view->registerJsFile(Turnstile::SCRIPT_URL, [
            'position' => View::POS_HEAD,
            'async' => true,
            'defer' => true,
        ]);

        $input = $this->model !== null && $this->attribute !== null
            ? Html::activeHiddenInput($this->model, $this->attribute, ['id' => $this->options['id'], 'value' => ''])
            : Html::hiddenInput((string) $this->name, '', ['id' => $this->options['id']]);

        $data = array_filter([
            'sitekey' => $siteKey,
            'theme' => $this->theme,
            'size' => $this->size,
            'language' => $this->language ?? Yii::$app?->language,
            'action' => $this->action,
            'cdata' => $this->cData,
        ], static fn (?string $value): bool => $value !== null && $value !== '') + $this->widgetOptions;

        $container = $this->containerOptions;
        Html::addCssClass($container, 'cf-turnstile');
        $container['data'] = $data + ($container['data'] ?? []);

        return $input . Html::tag('div', '', $container);
    }
}
