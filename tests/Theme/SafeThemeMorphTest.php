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

namespace Milpa\Live\Tests\Theme;

use Milpa\Live\Theme\SafeThemeMorph;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SafeThemeMorph::class)]
final class SafeThemeMorphTest extends TestCase
{
    public function testEveryHueModeAndContrastPassesWcagContrastTargets(): void
    {
        foreach (SafeThemeMorph::MODES as $mode) {
            foreach (SafeThemeMorph::CONTRASTS as $contrast) {
                for ($hue = 0; $hue <= 360; $hue += 15) {
                    $theme = SafeThemeMorph::fromArray([
                        'mode' => $mode,
                        'contrast' => $contrast,
                        'palette' => [
                            'accentHue' => $hue,
                            'accentChroma' => 'vivid',
                        ],
                    ]);

                    foreach ($theme->contrastReport() as $pair => $metrics) {
                        self::assertTrue(
                            $metrics['passes'],
                            sprintf(
                                'WCAG contrast regression for mode=%s contrast=%s hue=%d pair=%s: ratio=%.2f < target=%.2f (%s on %s)',
                                $mode,
                                $contrast,
                                $hue,
                                $pair,
                                $metrics['ratio'],
                                $metrics['target'],
                                $metrics['foreground'],
                                $metrics['background'],
                            ),
                        );
                    }
                }
            }
        }
    }

    public function testEmitsLayeredCssOnlyWithReducedMotionAndTuiProjection(): void
    {
        $theme = SafeThemeMorph::fromArray([
            'mode' => 'light',
            'density' => 'compact',
            'contrast' => 'high',
            'palette' => ['accentHue' => 210, 'accentChroma' => 'balanced', 'neutralTint' => 'cool'],
            'geometry' => ['radius' => 'rounded', 'borderWeight' => 'strong'],
            'typography' => ['fontPreset' => 'editorial-serif', 'scale' => 'lg'],
            'chrome' => ['navStyle' => 'rail', 'reducedMotion' => true],
        ]);

        $css = $theme->toCss();
        self::assertStringStartsWith('@layer milpa.tokens {', $css);
        self::assertStringContainsString('[data-theme="light"]', $css);
        self::assertStringContainsString('--dur-base: 0ms;', $css);
        self::assertStringContainsString('--border-width: 2px;', $css);
        self::assertStringContainsString('--sidebar-w: 4.5rem;', $css);
        self::assertStringNotContainsString('url(', $css);
        self::assertStringNotContainsString('<script', $css);

        $tui = $theme->toTuiPalette();
        self::assertSame('light', $tui['mode']);
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $tui['accent']);
        self::assertSame($theme->toArray(), SafeThemeMorph::fromArray($theme->toArray())->toArray());
    }

    public function testRefusesUnknownKeysCssInjectionAndOutOfRangeHue(): void
    {
        try {
            SafeThemeMorph::fromArray(['rawCss' => 'body { background: url(https://evil.test); }']);
            self::fail('Expected unknown top-level key to be refused.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('Unknown key "rawCss"', $e->getMessage());
        }

        try {
            SafeThemeMorph::fromArray(['palette' => ['accentHue' => 420]]);
            self::fail('Expected out-of-range hue to be refused.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('between 0 and 360', $e->getMessage());
        }

        $this->expectException(\InvalidArgumentException::class);
        SafeThemeMorph::fromArray(['mode' => 'dark; } body { display:none']);
    }

    public function testCoversDefaultsAllPresetsAndSectionValidationErrors(): void
    {
        $defaults = SafeThemeMorph::defaults();
        self::assertSame('dark', $defaults->mode);
        self::assertStringContainsString('[data-theme="dark"]', $defaults->toCss());

        $variants = [
            [
                'mode' => 'dark',
                'density' => 'spacious',
                'palette' => ['accentHue' => 145, 'accentChroma' => 'muted', 'neutralTint' => 'neutral'],
                'geometry' => ['radius' => 'none', 'borderWeight' => 'hairline'],
                'typography' => ['fontPreset' => 'system-sans', 'scale' => 'sm'],
                'chrome' => ['navStyle' => 'topbar', 'reducedMotion' => false],
            ],
            [
                'mode' => 'light',
                'density' => 'comfortable',
                'palette' => ['accentHue' => 300, 'accentChroma' => 'vivid', 'neutralTint' => 'warm'],
                'geometry' => ['radius' => 'pill', 'borderWeight' => 'regular'],
                'typography' => ['fontPreset' => 'grotesk-mono', 'scale' => 'md'],
                'chrome' => ['navStyle' => 'sidebar', 'reducedMotion' => false],
            ],
        ];

        foreach ($variants as $spec) {
            $theme = SafeThemeMorph::fromArray($spec);
            self::assertNotEmpty($theme->tokens());
            foreach ($theme->contrastReport() as $pair) {
                self::assertTrue($pair['passes']);
            }
        }

        $invalidSpecs = [
            ['palette' => 'not-an-array'],
            ['palette' => ['unknown' => 1]],
            ['palette' => ['accentHue' => 'blue']],
            ['chrome' => ['reducedMotion' => 'yes']],
            ['density' => 123],
        ];

        foreach ($invalidSpecs as $bad) {
            try {
                SafeThemeMorph::fromArray($bad);
                self::fail('Expected invalid theme spec to throw.');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
