# Changelog

All notable changes to this project are documented in this file. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.0.0] - 2026-12-07

### Added

- `Turnstile` application component with the site key, the secret and the verifier.
- `TurnstileWidget` input widget (implicit rendering, theme, size, language, action, cData, any `data-*` option).
- `TurnstileValidator` model validator: token from the attribute or the `cf-turnstile-response` field, optional
  hostname and action checks, one siteverify call per token, no bypass for AJAX requests.
- `Verifier` for the siteverify endpoint over any PSR-18 client (Guzzle by default); fails closed.
- `testing\FakeVerifier` and `testing\TestKeys` for the tests of applications.

[Unreleased]: https://github.com/make-web-apps/yii2-turnstile/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/make-web-apps/yii2-turnstile/releases/tag/v1.0.0
