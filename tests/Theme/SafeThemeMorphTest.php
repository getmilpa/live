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
        self::assertStringContainsString('--stagger-tight: 0ms;', $css);
        self::assertStringContainsString('--stagger-base: 0ms;', $css);
        self::assertStringContainsString('--stagger-loose: 0ms;', $css);
        self::assertStringContainsString('--border-width: 2px;', $css);
        self::assertStringContainsString('--sidebar-w: 4.5rem;', $css);
        self::assertStringContainsString('--control-min: max(32px, 2rem);', $css);
        self::assertStringContainsString('--radius-2xl: 2.25rem;', $css);
        self::assertStringContainsString('--font-serif:', $css);
        self::assertStringContainsString('--text-2xs:', $css);
        self::assertStringContainsString('--text-6xl:', $css);
        self::assertStringContainsString('--secondary:', $css);
        self::assertStringContainsString('--syntax-keyword:', $css);
        self::assertStringContainsString('--viz-1:', $css);
        self::assertStringNotContainsString('url(', $css);
        self::assertStringNotContainsString('<script', $css);

        self::assertSame([
            'data-theme' => 'light',
            'data-density' => 'compact',
            'data-contrast' => 'high',
            'data-nav-style' => 'rail',
            'data-reduced-motion' => 'true',
        ], $theme->htmlAttributes());

        $tui = $theme->toTuiPalette();
        self::assertSame('light', $tui['mode']);
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $tui['accent']);
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $tui['surface']);
        self::assertSame($theme->toArray(), SafeThemeMorph::fromArray($theme->toArray())->toArray());
    }

    public function testGlassModeEmitsTranslucentSurfacesWithOpaqueBgAndBackdrop(): void
    {
        $glass = SafeThemeMorph::fromArray([
            'mode' => 'dark',
            'density' => 'spacious',
            'contrast' => 'standard',
            'palette' => ['accentHue' => 210, 'accentChroma' => 'balanced', 'neutralTint' => 'cool'],
            'geometry' => ['radius' => 'rounded', 'borderWeight' => 'hairline'],
        ]);

        $tokens = $glass->tokens();
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $tokens['--bg']);
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}cc$/', $tokens['--surface']);
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}d9$/', $tokens['--surface-raised']);
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}ee$/', $tokens['--overlay']);
        self::assertSame('blur(14px) saturate(1.2)', $tokens['--surface-backdrop']);
        self::assertSame('0.1563rem', $tokens['--space-0_5']);
        self::assertSame('max(50px, 3.125rem)', $tokens['--control-min']);

        // TUI projection always collapses translucent surfaces onto opaque --bg as #rrggbb.
        $tui = $glass->toTuiPalette();
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $tui['surface']);

        foreach ($glass->contrastReport() as $metrics) {
            self::assertTrue($metrics['passes']);
        }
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
