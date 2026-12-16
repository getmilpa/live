<?php

/**
 * This file is part of Milpa Live — the render-target-agnostic live component core of the Milpa PHP framework.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/live
 */

declare(strict_types=1);

namespace Milpa\Live\Tests\Expressions;

use Milpa\Live\Expressions\SafeUrl;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SafeUrl::class)]
final class SafeUrlTest extends TestCase
{
    public function testAllowsRelativeHttpsHttpMailtoFragmentsAndQueries(): void
    {
        self::assertSame('/athletes/42', SafeUrl::sanitize('  /athletes/42  '));
        self::assertSame('#summary', SafeUrl::sanitize('#summary'));
        self::assertSame('?page=2&sort=name', SafeUrl::sanitize('?page=2&sort=name'));
        self::assertSame('https://muscul.io/plans', SafeUrl::sanitize('https://muscul.io/plans'));
        self::assertSame('http://localhost:8080/live', SafeUrl::sanitize('http://localhost:8080/live'));
        self::assertSame('mailto:coach@muscul.io', SafeUrl::sanitize('mailto:coach@muscul.io'));
        self::assertTrue(SafeUrl::isSafe('/dashboard'));
    }

    public function testRefusesExecutableOpaqueControlAndProtocolRelativeUrls(): void
    {
        $malicious = [
            '',
            '   ',
            'javascript:alert(1)',
            'JaVaScRiPt:alert(1)',
            "java\tscript:alert(1)",
            "https://muscul.io/\r\nSet-Cookie: a=b",
            'data:text/html,<script>alert(1)</script>',
            'vbscript:msgbox(1)',
            'file:///etc/passwd',
            '//evil.example/phish',
            'https://muscul.io\\evil',
            'https://',
            'mailto:not-an-email',
            'relative-without-leading-slash',
        ];

        foreach ($malicious as $candidate) {
            self::assertNull(SafeUrl::sanitize($candidate), sprintf('Expected "%s" to be refused.', $candidate));
            self::assertFalse(SafeUrl::isSafe($candidate));
        }
    }
}
