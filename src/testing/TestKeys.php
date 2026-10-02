<?php

declare(strict_types=1);

namespace makeweb\turnstile\testing;

/**
 * Test keys of Cloudflare for development and tests:
 * https://developers.cloudflare.com/turnstile/troubleshooting/testing/
 *
 * The test secret keys accept only {@see self::DUMMY_TOKEN}, which the test site keys produce; real keys reject it.
 */
final class TestKeys
{
    /** visible widget, always passes */
    public const SITE_KEY_PASSES = '1x00000000000000000000AA';

    /** visible widget, always fails */
    public const SITE_KEY_FAILS = '2x00000000000000000000AB';

    /** invisible widget, always passes */
    public const SITE_KEY_INVISIBLE_PASSES = '1x00000000000000000000BB';

    /** invisible widget, always fails */
    public const SITE_KEY_INVISIBLE_FAILS = '2x00000000000000000000BB';

    /** visible widget, forces an interactive challenge */
    public const SITE_KEY_FORCES_CHALLENGE = '3x00000000000000000000FF';

    /** siteverify always passes */
    public const SECRET_PASSES = '1x0000000000000000000000000000000AA';

    /** siteverify always fails */
    public const SECRET_FAILS = '2x0000000000000000000000000000000AA';

    /** siteverify answers "token already spent" (`timeout-or-duplicate`) */
    public const SECRET_TOKEN_SPENT = '3x0000000000000000000000000000000AA';

    /** token produced by the test site keys */
    public const DUMMY_TOKEN = 'XXXX.DUMMY.TOKEN.XXXX';

    private function __construct()
    {
    }
}
