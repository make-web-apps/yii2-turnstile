# Cloudflare Turnstile for Yii 2

[![CI](https://github.com/make-web-apps/yii2-turnstile/actions/workflows/ci.yml/badge.svg)](https://github.com/make-web-apps/yii2-turnstile/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/make-web/yii2-turnstile.svg)](https://packagist.org/packages/make-web/yii2-turnstile)
[![License](https://img.shields.io/packagist/l/make-web/yii2-turnstile.svg)](LICENSE)

[Cloudflare Turnstile](https://developers.cloudflare.com/turnstile/) is a free, privacy-friendly CAPTCHA alternative
(a drop-in replacement for Google reCAPTCHA). This extension adds it to Yii 2 forms:

- **`TurnstileWidget`** - the widget in an `ActiveForm` field,
- **`TurnstileValidator`** - the server-side check of the token in the model rules,
- **`Verifier`** - the client of the siteverify endpoint over any PSR-18 HTTP client (Guzzle by default),
- **`testing\FakeVerifier`**, **`testing\TestKeys`** - for the tests of your application.

The domain does not have to use Cloudflare DNS or proxy; a free Cloudflare account and a widget are enough.

## Security

- The token is **always** checked on the server - there is no bypass for AJAX or any other request.
- The verifier **fails closed**: when Cloudflare cannot be reached, answers with an error status or invalid JSON, the
  form is rejected (the error is logged), it never throws and never lets the form through.
- The secret is sent in the POST body, never in the URL.
- A token is valid once: the validator remembers the result per token, so validating a model twice in one request
  does not fail with `timeout-or-duplicate`.
- Optional checks of the `hostname` and the `action` the widget was solved with.

## Requirements

- PHP 8.1 or newer
- Yii 2.0.45 or newer
- a PSR-18 HTTP client with PSR-17 factories - `guzzlehttp/guzzle` ^7.4 is used when none is configured

## Installation

```bash
composer require make-web/yii2-turnstile guzzlehttp/guzzle
```

Create a widget in the Cloudflare dashboard (**Turnstile → Add widget**) with the hostnames of your site and copy its
site key and secret key.

## Configuration

```php
// config/web.php
'components' => [
    'turnstile' => [
        'class' => \makeweb\turnstile\Turnstile::class,
        'siteKey' => getenv('TURNSTILE_SITE_KEY'),
        'secret' => getenv('TURNSTILE_SECRET'),
    ],
],
```

Keep the secret out of the code (environment variables, secrets of the server).

## Usage

The model:

```php
use makeweb\turnstile\TurnstileValidator;

class SignupForm extends \yii\base\Model
{
    public $email;
    public $captcha;

    public function rules(): array
    {
        return [
            // ...
            ['captcha', TurnstileValidator::class],
        ];
    }
}
```

The view:

```php
use makeweb\turnstile\TurnstileWidget;

<?php $form = ActiveForm::begin(); ?>
    <?= $form->field($model, 'email') ?>
    <?= $form->field($model, 'captcha')->label(false)->widget(TurnstileWidget::class) ?>
    <?= Html::submitButton('Sign up') ?>
<?php ActiveForm::end(); ?>
```

The widget renders the container `div.cf-turnstile` and an empty hidden input of the attribute (for the id and the
error state of the field). The Cloudflare script adds the field `cf-turnstile-response` with the token to the form and
the validator reads it from there.

### Widget options

| Property | Description |
|---|---|
| `siteKey` | site key; default - the one of the component |
| `theme` | `auto` (default), `light`, `dark` |
| `size` | `normal` (default), `flexible`, `compact` |
| `language` | e.g. `pl`, `en-US`, `auto`; default - the language of the application |
| `action` | action name returned by siteverify (see `TurnstileValidator::$action`) |
| `cData` | customer data returned by siteverify |
| `widgetOptions` | any other `data-*` option, e.g. `['appearance' => 'interaction-only', 'refresh-expired' => 'auto']` |
| `containerOptions` | HTML attributes of the container |
| `turnstile` | component id, configuration or instance (default `turnstile`) |

See [widget configurations](https://developers.cloudflare.com/turnstile/get-started/client-side-rendering/widget-configurations/)
for all the options of Cloudflare.

### Validator options

| Property | Description |
|---|---|
| `hostname` | hostname or list of hostnames the widget must have been solved on; `null` (default) - not checked |
| `action` | action the widget must have been rendered with; `null` (default) - not checked |
| `responseField` | request field with the token when the attribute is empty (default `cf-turnstile-response`) |
| `sendRemoteIp` | pass the IP address of the visitor to Cloudflare (default `true`) |
| `message` | error message (default: the message of the Yii captcha validator, translated by Yii) |
| `turnstile` | component id, configuration or instance (default `turnstile`) |

```php
['captcha', TurnstileValidator::class, 'hostname' => 'www.example.com', 'action' => 'signup',
    'message' => 'Please confirm that you are not a robot.'],
```

### Verifying a token directly

```php
$result = Yii::$app->turnstile->verifier->verify($token, Yii::$app->request->userIP);
if ($result->success) {
    // $result->hostname, $result->action, $result->cdata, $result->challengeTs
} else {
    // $result->errorCodes, e.g. ['timeout-or-duplicate']
}
```

### Another HTTP client

Any PSR-18 client with PSR-17 request and stream factories:

```php
'turnstile' => [
    'class' => \makeweb\turnstile\Turnstile::class,
    'siteKey' => getenv('TURNSTILE_SITE_KEY'),
    'verifier' => fn () => new \makeweb\turnstile\Verifier(
        getenv('TURNSTILE_SECRET'),
        $psr18Client,
        $psr17Factory,
        $psr17Factory,
    ),
],
```

## Development and tests

Cloudflare provides [test keys](https://developers.cloudflare.com/turnstile/troubleshooting/testing/), available as
constants of `makeweb\turnstile\testing\TestKeys` - e.g. for the development environment:

```dotenv
TURNSTILE_SITE_KEY=1x00000000000000000000AA
TURNSTILE_SECRET=1x0000000000000000000000000000000AA
```

In the automated tests of your application, replace the verifier so that no request goes to Cloudflare. The
`FakeVerifier` accepts only `FakeVerifier::VALID_TOKEN` (the dummy token of the test keys):

```php
// config/test.php
'components' => [
    'turnstile' => [
        'verifier' => \makeweb\turnstile\testing\FakeVerifier::class,
    ],
],
```

```php
$I->submitForm('#signup-form', ['SignupForm[email]' => 'user@example.com', 'cf-turnstile-response' => FakeVerifier::VALID_TOKEN]);
```

Tests of the extension:

```bash
composer install
composer test
composer analyse
```

## Migrating from reCAPTCHA

1. Create a Turnstile widget and replace the reCAPTCHA keys with the Turnstile ones.
2. Replace the reCAPTCHA widget with `TurnstileWidget` and its validator with `TurnstileValidator`.
3. Remove the reCAPTCHA extension and mention Cloudflare in the privacy policy of your site.

## License

MIT, see [LICENSE](LICENSE).
