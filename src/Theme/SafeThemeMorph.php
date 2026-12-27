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

namespace Milpa\Live\Theme;

/**
 * Governed parametric theme morphing contract with deterministic OKLCH color generation and
 * automated WCAG 2.1 AA/AAA contrast enforcement.
 *
 * Agents and humans morph an application's visual identity across six closed axes (mode, density,
 * contrast, palette, geometry, typography, chrome) without ever writing raw CSS, `url(...)`, or
 * arbitrary selectors. Every emitted color pair is verified in pure PHP against WCAG 2.1 relative
 * luminance thresholds (`4.5:1` for standard text, `7.0:1` for high contrast, `3.0:1` for UI
 * borders), adjusting lightness deterministically whenever a raw hue/chroma choice would regress
 * legibility.
 */
final readonly class SafeThemeMorph
{
    /** @var list<string> */
    public const MODES = ['dark', 'light'];

    /** @var list<string> */
    public const DENSITIES = ['compact', 'comfortable', 'spacious'];

    /** @var list<string> */
    public const CONTRASTS = ['standard', 'high'];

    /** @var list<string> */
    public const ACCENT_CHROMAS = ['muted', 'balanced', 'vivid'];

    /** @var list<string> */
    public const NEUTRAL_TINTS = ['warm', 'neutral', 'cool'];

    /** @var list<string> */
    public const RADII = ['none', 'subtle', 'rounded', 'pill'];

    /** @var list<string> */
    public const BORDER_WEIGHTS = ['hairline', 'regular', 'strong'];

    /** @var list<string> */
    public const FONT_PRESETS = ['grotesk-mono', 'system-sans', 'editorial-serif'];

    /** @var list<string> */
    public const TYPE_SCALES = ['sm', 'md', 'lg'];

    /** @var list<string> */
    public const NAV_STYLES = ['sidebar', 'rail', 'topbar'];

    /** @var list<string> */
    private const TOP_KEYS = ['mode', 'density', 'contrast', 'palette', 'geometry', 'typography', 'chrome'];

    /** @var list<string> */
    private const PALETTE_KEYS = ['accentHue', 'accentChroma', 'neutralTint'];

    /** @var list<string> */
    private const GEOMETRY_KEYS = ['radius', 'borderWeight'];

    /** @var list<string> */
    private const TYPOGRAPHY_KEYS = ['fontPreset', 'scale'];

    /** @var list<string> */
    private const CHROME_KEYS = ['navStyle', 'reducedMotion'];

    /** @var array<string, array{0: float, 1: float}> */
    private const STATUS_COLORS = [
        'success' => [150.0, 0.14], 'warning' => [60.0, 0.15], 'danger' => [25.0, 0.17], 'info' => [245.0, 0.14],
    ];

    /** @var array<string, string> */
    private const SYNTAX_MAP = [
        'bg' => 'bg', 'text' => 'text', 'keyword' => 'accent-text', 'string' => 'secondary-text',
        'comment' => 'text-muted', 'function' => 'warning', 'number' => 'info',
        'punctuation' => 'text-secondary', 'variable' => 'text', 'tag' => 'danger', 'attribute' => 'success',
    ];

    public function __construct(
        public string $mode = 'dark',
        public string $density = 'comfortable',
        public string $contrast = 'standard',
        public float $accentHue = 85.0,
        public string $accentChroma = 'balanced',
        public string $neutralTint = 'warm',
        public string $radius = 'subtle',
        public string $borderWeight = 'regular',
        public string $fontPreset = 'grotesk-mono',
        public string $typeScale = 'md',
        public string $navStyle = 'sidebar',
        public bool $reducedMotion = false,
    ) {
        self::assertIn('mode', $mode, self::MODES);
        self::assertIn('density', $density, self::DENSITIES);
        self::assertIn('contrast', $contrast, self::CONTRASTS);
        if (!is_finite($accentHue) || $accentHue < 0.0 || $accentHue > 360.0) {
            throw new \InvalidArgumentException('palette.accentHue must be a finite number between 0 and 360.');
        }
        self::assertIn('palette.accentChroma', $accentChroma, self::ACCENT_CHROMAS);
        self::assertIn('palette.neutralTint', $neutralTint, self::NEUTRAL_TINTS);
        self::assertIn('geometry.radius', $radius, self::RADII);
        self::assertIn('geometry.borderWeight', $borderWeight, self::BORDER_WEIGHTS);
        self::assertIn('typography.fontPreset', $fontPreset, self::FONT_PRESETS);
        self::assertIn('typography.scale', $typeScale, self::TYPE_SCALES);
        self::assertIn('chrome.navStyle', $navStyle, self::NAV_STYLES);
    }

    /**
     * Returns Milpa's canonical dark tierra/oro default theme specification.
     */
    public static function defaults(): self
    {
        return new self();
    }

    /**
     * Builds a validated theme morph specification from a closed declarative array.
     *
     * Unknown top-level or nested keys are refused loudly so no raw CSS or arbitrary declarations
     * can bypass the parametric contract.
     *
     * @param array<string, mixed> $spec
     *
     * @throws \InvalidArgumentException When any key is unknown or any value is out of bounds.
     */
    public static function fromArray(array $spec): self
    {
        self::assertAllowedKeys('theme', $spec, self::TOP_KEYS);

        $palette = self::extractSection($spec, 'palette', self::PALETTE_KEYS);
        $geometry = self::extractSection($spec, 'geometry', self::GEOMETRY_KEYS);
        $typography = self::extractSection($spec, 'typography', self::TYPOGRAPHY_KEYS);
        $chrome = self::extractSection($spec, 'chrome', self::CHROME_KEYS);

        $hueRaw = $palette['accentHue'] ?? 85.0;
        if (!\is_int($hueRaw) && !\is_float($hueRaw)) {
            throw new \InvalidArgumentException('palette.accentHue must be a numeric degree value between 0 and 360.');
        }

        $reducedMotion = $chrome['reducedMotion'] ?? false;
        if (!\is_bool($reducedMotion)) {
            throw new \InvalidArgumentException('chrome.reducedMotion must be a boolean.');
        }

        return new self(
            mode: self::stringField($spec, 'mode', 'dark'),
            density: self::stringField($spec, 'density', 'comfortable'),
            contrast: self::stringField($spec, 'contrast', 'standard'),
            accentHue: (float) $hueRaw,
            accentChroma: self::stringField($palette, 'accentChroma', 'balanced'),
            neutralTint: self::stringField($palette, 'neutralTint', 'warm'),
            radius: self::stringField($geometry, 'radius', 'subtle'),
            borderWeight: self::stringField($geometry, 'borderWeight', 'regular'),
            fontPreset: self::stringField($typography, 'fontPreset', 'grotesk-mono'),
            typeScale: self::stringField($typography, 'scale', 'md'),
            navStyle: self::stringField($chrome, 'navStyle', 'sidebar'),
            reducedMotion: $reducedMotion,
        );
    }

    /**
     * Serializes the theme specification into its canonical nested array representation.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'density' => $this->density,
            'contrast' => $this->contrast,
            'palette' => [
                'accentHue' => $this->accentHue,
                'accentChroma' => $this->accentChroma,
                'neutralTint' => $this->neutralTint,
            ],
            'geometry' => [
                'radius' => $this->radius,
                'borderWeight' => $this->borderWeight,
            ],
            'typography' => [
                'fontPreset' => $this->fontPreset,
                'scale' => $this->typeScale,
            ],
            'chrome' => [
                'navStyle' => $this->navStyle,
                'reducedMotion' => $this->reducedMotion,
            ],
        ];
    }

    /**
     * Computes every semantic CSS custom property guaranteed to satisfy WCAG 2.1 contrast targets.
     *
     * @return array<string, string>
     */
    public function tokens(): array
    {
        $resolved = $this->resolveColors();
        $spacing = $this->resolveSpacing();
        $radii = $this->resolveRadii();
        $type = $this->resolveTypography();
        $chrome = $this->resolveChrome();

        return array_merge($resolved['tokens'], $spacing, $radii, $type, $chrome);
    }

    /**
     * Returns the WCAG 2.1 contrast verification report for every foreground/background pair
     * generated by this theme specification.
     *
     * @return array<string, array{foreground: string, background: string, ratio: float, target: float, passes: bool}>
     */
    public function contrastReport(): array
    {
        return $this->resolveColors()['report'];
    }

    /**
     * Renders the morphed tokens strictly inside `@layer milpa.tokens` with zero raw user CSS.
     *
     * Safe under `style-src-attr 'none'`: only a single `<style>` block with semantic custom
     * properties is emitted, never inline styles or `url(...)` values.
     */
    public function toCss(): string
    {
        $lines = [];
        foreach ($this->tokens() as $property => $value) {
            $lines[] = sprintf('  %s: %s;', $property, $value);
        }

        $selector = $this->mode === 'dark'
            ? ':root, [data-theme="dark"]'
            : ':root, [data-theme="light"]';

        return "@layer milpa.tokens {\n"
            . $selector . " {\n"
            . implode("\n", $lines) . "\n"
            . "}\n"
            . "}\n";
    }

    /**
     * Returns the canonical HTML root attributes matching this theme specification.
     *
     * @return array<string, string>
     */
    public function htmlAttributes(): array
    {
        return [
            'data-theme' => $this->mode,
            'data-density' => $this->density,
            'data-contrast' => $this->contrast,
            'data-nav-style' => $this->navStyle,
            'data-reduced-motion' => $this->reducedMotion ? 'true' : 'false',
        ];
    }

    /**
     * Projects the resolved color palette into a compact TUI/terminal color map (`#rrggbb`).
     *
     * @return array<string, string>
     */
    public function toTuiPalette(): array
    {
        $tokens = $this->resolveColors()['tokens'];
        $bgRgb = self::parseHex($tokens['--bg']);
        $surfaceRgb = self::composeRgb(self::parseHex($tokens['--surface']), $bgRgb);

        return [
            'mode' => $this->mode,
            'bg' => $tokens['--bg'],
            'surface' => self::formatHex($surfaceRgb),
            'border' => $tokens['--border'],
            'text' => $tokens['--text'],
            'muted' => $tokens['--text-muted'],
            'accent' => $tokens['--accent'],
            'accentText' => $tokens['--accent-text'],
            'onAccent' => $tokens['--text-on-accent'],
            'success' => $tokens['--success'],
            'warning' => $tokens['--warning'],
            'danger' => $tokens['--danger'],
            'info' => $tokens['--info'],
        ];
    }

    /**
     * Converts perceptual OKLCH `(L ∈ [0,1], C ≥ 0, H ∈ [0,360])` into an in-gamut sRGB `#rrggbb`
     * hex string by binary-searching chroma downward when outside sRGB gamut.
     */
    public static function oklchToHex(float $l, float $c, float $h): string
    {
        $l = max(0.0, min(1.0, $l));
        $c = max(0.0, $c);
        $hRad = fmod($h, 360.0) * M_PI / 180.0;
        $cosH = cos($hRad);
        $sinH = sin($hRad);

        $rgb = self::oklabToLinearRgb($l, $c * $cosH, $c * $sinH);
        if (!self::inSrgbGamut($rgb)) {
            $low = 0.0;
            $high = $c;
            for ($i = 0; $i < 16; $i++) {
                $mid = ($low + $high) / 2.0;
                if (self::inSrgbGamut(self::oklabToLinearRgb($l, $mid * $cosH, $mid * $sinH))) {
                    $low = $mid;
                } else {
                    $high = $mid;
                }
            }
            $rgb = self::oklabToLinearRgb($l, $low * $cosH, $low * $sinH);
        }

        $r = self::linearToSrgbByte($rgb[0]);
        $g = self::linearToSrgbByte($rgb[1]);
        $b = self::linearToSrgbByte($rgb[2]);

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Computes the WCAG 2.1 contrast ratio (`1.0` to `21.0`) between two `#rrggbb` hex colors.
     */
    public static function contrastRatio(string $hexA, string $hexB): float
    {
        return self::ratioFromLuminance(self::relativeLuminance($hexA), self::relativeLuminance($hexB));
    }

    /**
     * @return array{
     *   tokens: array<string, string>,
     *   report: array<string, array{foreground: string, background: string, ratio: float, target: float, passes: bool}>
     * }
     */
    private function resolveColors(): array
    {
        $dark = $this->mode === 'dark';
        $high = $this->contrast === 'high';
        $targetText = $high ? 7.0 : 4.5;
        $targetMuted = $high ? 5.5 : 4.5;
        $targetUi = $high ? 4.5 : 3.0;

        [$nh, $nc] = match ($this->neutralTint) {
            'warm' => [65.0, 0.014],
            'cool' => [250.0, 0.015],
            default => [0.0, 0.0],
        };
        $chroma = match ($this->accentChroma) {
            'muted' => 0.09,
            'vivid' => 0.2,
            default => 0.145,
        };

        // Glass mode is expressed through existing axes; --bg always stays opaque.
        $glass = $this->neutralTint === 'cool' && $this->borderWeight === 'hairline';
        $secondaryHue = 115.0 + 3.0 * sin($this->accentHue * M_PI / 180.0);
        $tokens = $this->resolveSurfaceTokens($dark, $high, $nh, $nc, $chroma, $glass, $secondaryHue);

        $bg = $tokens['--bg'];
        $bgRgb = self::parseHex($bg);
        $lum = static fn (string $color): float => self::luminanceRgb(self::composeRgb(self::parseHex($color), $bgRgb));
        $surfaceLuminances = array_map($lum, array_values($tokens));
        $worst = $dark ? max($surfaceLuminances) : min($surfaceLuminances);
        $ink = $dark ? '#0b0a09' : '#ffffff';
        $inkLum = $lum($ink);
        $paint = static fn (float $l, float $c, float $h, ?float $min = null, bool $fill = false): string => self::paintColor($l, $c, $h, $min ?? $targetUi, $fill, $dark, $worst, $inkLum, $targetText, $lum);

        $tokens = $this->resolvePaintedTokens($tokens, $dark, $high, $nh, $nc, $chroma, $secondaryHue, $ink, $targetUi, $targetText, $paint);
        $tokens = array_merge($tokens, self::resolveSeries($this->accentHue, $dark, $paint));
        $tokens['--surface-backdrop'] = $glass ? 'blur(14px) saturate(1.2)' : 'none';

        $composedSurface = self::formatHex(self::composeRgb(self::parseHex($tokens['--surface']), $bgRgb));
        $report = [
            'text_on_bg' => self::measure($tokens['--text'], $bg, $targetText),
            'text_secondary_on_bg' => self::measure($tokens['--text-secondary'], $bg, $targetText),
            'text_muted_on_surface' => self::measure($tokens['--text-muted'], $composedSurface, $targetMuted),
            'text_on_accent' => self::measure($tokens['--text-on-accent'], $tokens['--accent'], $targetText),
            'accent_text_on_bg' => self::measure($tokens['--accent-text'], $bg, $targetText),
            'border_on_bg' => self::measure($tokens['--border'], $bg, $targetUi),
        ];

        return ['tokens' => $tokens, 'report' => $report];
    }

    /**
     * @return array<string, string>
     */
    private function resolveSurfaceTokens(bool $dark, bool $high, float $nh, float $nc, float $chroma, bool $glass, float $secondaryHue): array
    {
        $neutral = static fn (float $d, float $l, float $saturation = 1.0): string => self::oklchToHex($dark ? $d : $l, $nc * $saturation, $nh);
        $tint = static fn (float $h): string => self::oklchToHex($dark ? 0.235 : 0.94, min(0.045, $chroma * 0.35), $h);

        $bg = $neutral($high ? 0.13 : 0.17, $high ? 0.99 : 0.965, $dark ? 1.0 : 0.6);
        $surface = $neutral($high ? 0.18 : 0.22, $high ? 0.96 : 0.99, $dark ? 1.0 : 0.4);
        $raised = $neutral($high ? 0.24 : 0.28, 1.0, $dark ? 1.0 : 0.0);

        $tokens = [
            '--bg' => $bg,
            '--surface' => $surface . ($glass ? 'cc' : ''),
            '--surface-raised' => $raised . ($glass ? 'd9' : ''),
            '--overlay' => $raised . ($glass ? 'ee' : ''),
            '--accent-subtle' => $tint($this->accentHue),
            '--secondary-subtle' => $tint($secondaryHue),
        ];
        foreach (self::STATUS_COLORS as $key => [$h]) {
            $tokens['--' . $key . '-bg'] = $tint($h);
        }

        return $tokens;
    }

    /**
     * @param callable(string): float $lum
     */
    private static function paintColor(float $l, float $c, float $h, float $threshold, bool $fill, bool $dark, float $worst, float $inkLum, float $targetText, callable $lum): string
    {
        $ok = static function (string $color) use ($threshold, $fill, $targetText, $worst, $inkLum, $lum): bool {
            $y = $lum($color);

            return self::ratioFromLuminance($y, $worst) >= $threshold
                && (!$fill || self::ratioFromLuminance($y, $inkLum) >= $targetText);
        };

        $initial = self::oklchToHex($l, $c, $h);
        if ($ok($initial)) {
            return $initial;
        }

        $good = $dark ? 1.0 : 0.0;
        $bad = $l;
        for ($i = 0; $i < 16; $i++) {
            $mid = ($good + $bad) / 2.0;
            if ($ok(self::oklchToHex($mid, $c, $h))) {
                $good = $mid;
            } else {
                $bad = $mid;
            }
        }

        return self::oklchToHex($good, $c, $h);
    }

    /**
     * @param array<string, string>                                 $tokens
     * @param callable(float, float, float, ?float=, bool=): string $paint
     *
     * @return array<string, string>
     */
    private function resolvePaintedTokens(array $tokens, bool $dark, bool $high, float $nh, float $nc, float $chroma, float $secondaryHue, string $ink, float $targetUi, float $targetText, callable $paint): array
    {
        $neutral = static fn (float $d, float $l): string => self::oklchToHex($dark ? $d : $l, $nc, $nh);
        $text = static fn (float $d, float $l, float $c, float $h): string => $paint($dark ? $d : $l, $c, $h, $targetText);

        $tokens['--text'] = $text(0.95, 0.2, $nc * 0.5, $nh);
        $tokens['--text-secondary'] = $text(0.84, 0.32, $nc * 0.6, $nh);
        $tokens['--text-muted'] = $text(0.75, 0.42, $nc * 0.6, $nh);
        $tokens['--border-subtle'] = $neutral($high ? 0.45 : 0.34, $high ? 0.69 : 0.86);
        $tokens['--border'] = $paint($dark ? 0.46 : 0.55, $nc, $nh);
        $tokens['--border-strong'] = $paint($dark ? 0.64 : 0.43, $nc, $nh, $high ? 5.5 : 4.0);
        $tokens['--text-on-accent'] = $ink;
        $tokens['--on-secondary'] = $ink;
        $tokens['--on-danger'] = $ink;
        $tokens['--accent-text'] = $text(0.8, 0.46, $chroma, $this->accentHue);
        $tokens['--secondary-text'] = $text(0.77, 0.46, 0.12, $secondaryHue);
        $tokens['--secondary-border'] = $paint($dark ? 0.45 : 0.68, 0.085, $secondaryHue);

        foreach (self::STATUS_COLORS as $key => [$h, $c]) {
            $tokens['--' . $key] = $text($key === 'warning' ? 0.8 : 0.76, 0.46, $c, $h);
            $tokens['--' . $key . '-border'] = $paint($dark ? 0.42 : 0.76, 0.09, $h);
        }

        $fills = [
            ['accent', $this->accentHue, $chroma, $dark ? ($high ? 0.8 : 0.76) : ($high ? 0.42 : 0.52)],
            ['secondary', $secondaryHue, 0.12, $dark ? 0.72 : 0.44],
            ['danger', self::STATUS_COLORS['danger'][0], self::STATUS_COLORS['danger'][1], $dark ? 0.76 : 0.46],
        ];
        foreach ($fills as [$key, $h, $c, $lightness]) {
            $base = '--' . $key;
            $min = $key === 'danger' ? $targetText : $targetUi;
            $step = $dark ? 0.06 : -0.06;
            $tokens[$base] = $paint($lightness, $c, $h, $min, true);
            $tokens[$base . '-hover'] = $paint($lightness + $step, $c, $h, $min, true);
            $tokens[$base . '-active'] = $paint($lightness + ($dark ? -$step : 2.0 * $step), $c, $h, $min, true);
        }

        $tokens['--focus'] = $tokens['--accent-text'];
        foreach (self::SYNTAX_MAP as $name => $key) {
            $tokens['--syntax-' . $name] = $tokens['--' . $key];
        }

        return $tokens;
    }

    /**
     * Rotates the six perceptual data-visualization series so `--viz-1` starts at the anchor
     * closest to the brand accent hue while keeping series order stable across light/dark modes.
     *
     * @param callable(float, float, float, ?float=, bool=): string $paint
     *
     * @return array<string, string>
     */
    private static function resolveSeries(float $hue, bool $dark, callable $paint): array
    {
        $anchors = [85.0, 255.0, 170.0, 350.0, 215.0, 45.0];
        $colors = $dark ? [
            [0.895, 0.2, 100.0],
            [0.645, 0.175, 270.0],
            [0.895, 0.15, 175.0],
            [0.665, 0.175, 5.0],
            [0.775, 0.1, 230.0],
            [0.765, 0.125, 60.0],
        ] : [
            [0.51, 0.2, 90.0],
            [0.52, 0.2, 270.0],
            [0.41, 0.175, 180.0],
            [0.53, 0.2, 345.0],
            [0.29, 0.175, 230.0],
            [0.3, 0.15, 30.0],
        ];

        $distance = static fn (float $anchor): float => abs(fmod($anchor - $hue + 540.0, 360.0) - 180.0);
        $first = 0;
        foreach ($anchors as $index => $anchor) {
            if ($distance($anchor) < $distance($anchors[$first])) {
                $first = $index;
            }
        }

        $tokens = [];
        $count = \count($colors);
        for ($i = 0; $i < $count; $i++) {
            [$l, $c, $h] = $colors[($i + $first) % $count];
            $key = '--viz-' . ($i + 1);
            $tokens[$key] = $paint($l, $c, $h);
            $tokens[$key . '-active'] = $paint($l + ($dark ? 0.045 : -0.045), $c, $h);
        }

        return $tokens;
    }

    /**
     * @return array<string, string>
     */
    private function resolveSpacing(): array
    {
        $k = match ($this->density) {
            'compact' => 0.8,
            'spacious' => 1.25,
            default => 1.0,
        };

        $tokens = [
            '--control-min' => sprintf('max(%dpx, %s)', (int) round(40.0 * $k), self::formatRem(2.5 * $k)),
        ];

        $steps = [
            '0_5' => 0.5,
            '1' => 1.0,
            '1_5' => 1.5,
            '2' => 2.0,
            '3' => 3.0,
            '4' => 4.0,
            '5' => 5.0,
            '6' => 6.0,
            '7' => 7.0,
            '8' => 8.0,
        ];
        foreach ($steps as $label => $step) {
            $tokens['--space-' . $label] = self::formatRem($k * $step / 4.0);
        }

        return $tokens;
    }

    /**
     * @return array<string, string>
     */
    private function resolveRadii(): array
    {
        $tokens = [
            '--border-width' => match ($this->borderWeight) {
                'hairline' => '0.5px',
                'strong' => '2px',
                default => '1px',
            },
        ];

        $steps = match ($this->radius) {
            'none' => [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0],
            'rounded' => [0.375, 0.5, 0.75, 1.0, 1.25, 1.75, 2.25],
            'pill' => [0.5, 0.75, '9999px', 1.25, 1.75, 2.25, 2.75],
            default => [0.25, 0.375, 0.5, 0.625, 0.875, 1.25, 1.75],
        };

        foreach (['xs', 'sm', 'base', 'md', 'lg', 'xl', '2xl'] as $index => $size) {
            $step = $steps[$index];
            $tokens['--radius-' . $size] = \is_string($step)
                ? $step
                : ($step > 0.0 ? self::formatRem($step) : '0');
        }

        return $tokens;
    }

    /**
     * @return array<string, string>
     */
    private function resolveTypography(): array
    {
        $grotesk = $this->fontPreset === 'grotesk-mono';
        $editorial = $this->fontPreset === 'editorial-serif';

        $body = $grotesk
            ? "'Space Grotesk', system-ui, sans-serif"
            : 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
        $serif = $editorial
            ? 'Georgia, "Iowan Old Style", "Times New Roman", serif'
            : $body;
        $mono = $grotesk
            ? "'Space Mono', ui-monospace, monospace"
            : 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace';

        $tokens = [
            '--font-heading' => $editorial ? $serif : $body,
            '--font-body' => $body,
            '--font-serif' => $serif,
            '--font-mono' => $mono,
        ];

        $factor = match ($this->typeScale) {
            'sm' => 0.92,
            'lg' => 1.08,
            default => 1.0,
        };

        $sizes = [
            '2xs' => 11,
            'xs' => 12,
            'sm' => 14,
            'base' => 16,
            'lg' => 18,
            'xl' => 20,
            '2xl' => 24,
            '3xl' => 30,
            '4xl' => 38,
            '5xl' => 48,
            '6xl' => 60,
        ];
        foreach ($sizes as $name => $px) {
            $tokens['--text-' . $name] = self::formatRem($px * $factor / 16.0);
        }

        return $tokens;
    }

    /**
     * @return array<string, string>
     */
    private function resolveChrome(): array
    {
        $tokens = [
            '--sidebar-w' => match ($this->navStyle) {
                'rail' => '4.5rem',
                'topbar' => '0rem',
                default => '16rem',
            },
        ];

        if ($this->reducedMotion) {
            foreach (['fast', 'base', 'moderate', 'slow', 'deliberate'] as $key) {
                $tokens['--dur-' . $key] = '0ms';
            }
            foreach (['tight', 'base', 'loose'] as $key) {
                $tokens['--stagger-' . $key] = '0ms';
            }
        }

        return $tokens;
    }

    private static function formatRem(float $value): string
    {
        return rtrim(rtrim(sprintf('%.4f', round($value, 4, \PHP_ROUND_HALF_UP)), '0'), '.') . 'rem';
    }

    /**
     * @return array{foreground: string, background: string, ratio: float, target: float, passes: bool}
     */
    private static function measure(string $fg, string $bg, float $target): array
    {
        $ratio = round(self::contrastRatio($fg, $bg), 2);

        return [
            'foreground' => $fg,
            'background' => $bg,
            'ratio' => $ratio,
            'target' => $target,
            'passes' => $ratio >= $target,
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private static function oklabToLinearRgb(float $l, float $a, float $b): array
    {
        $l_ = $l + 0.3963377774 * $a + 0.2158037573 * $b;
        $m_ = $l - 0.1055613458 * $a - 0.0638541728 * $b;
        $s_ = $l - 0.0894841775 * $a - 1.2914855480 * $b;

        $l3 = $l_ * $l_ * $l_;
        $m3 = $m_ * $m_ * $m_;
        $s3 = $s_ * $s_ * $s_;

        return [
            +4.0767416621 * $l3 - 3.3077115913 * $m3 + 0.2309699292 * $s3,
            -1.2684380046 * $l3 + 2.6097574011 * $m3 - 0.3413193965 * $s3,
            -0.0041960863 * $l3 - 0.7034186147 * $m3 + 1.7076147010 * $s3,
        ];
    }

    /**
     * @param array{0: float, 1: float, 2: float} $rgb
     */
    private static function inSrgbGamut(array $rgb): bool
    {
        return $rgb[0] >= 0.0 && $rgb[0] <= 1.0
            && $rgb[1] >= 0.0 && $rgb[1] <= 1.0
            && $rgb[2] >= 0.0 && $rgb[2] <= 1.0;
    }

    private static function linearToSrgbByte(float $channel): int
    {
        $gamma = $channel <= 0.0031308
            ? 12.92 * $channel
            : 1.055 * ($channel ** (1.0 / 2.4)) - 0.055;

        return (int) round(255.0 * max(0.0, min(1.0, $gamma)));
    }

    private static function relativeLuminance(string $hex): float
    {
        return self::luminanceRgb(self::parseHex($hex));
    }

    /**
     * @return array{r: int, g: int, b: int, a: float}
     */
    private static function parseHex(string $hex): array
    {
        $clean = ltrim($hex, '#');
        $r = (int) hexdec(substr($clean, 0, 2));
        $g = (int) hexdec(substr($clean, 2, 2));
        $b = (int) hexdec(substr($clean, 4, 2));
        $a = \strlen($clean) >= 8 ? ((int) hexdec(substr($clean, 6, 2))) / 255.0 : 1.0;

        return ['r' => $r, 'g' => $g, 'b' => $b, 'a' => $a];
    }

    /**
     * @param array{r: int, g: int, b: int, a: float} $color
     * @param array{r: int, g: int, b: int, a: float} $base
     *
     * @return array{r: int, g: int, b: int, a: float}
     */
    private static function composeRgb(array $color, array $base): array
    {
        if ($color['a'] === 1.0) {
            return $color;
        }

        return [
            'r' => (int) round($color['r'] * $color['a'] + $base['r'] * (1.0 - $color['a'])),
            'g' => (int) round($color['g'] * $color['a'] + $base['g'] * (1.0 - $color['a'])),
            'b' => (int) round($color['b'] * $color['a'] + $base['b'] * (1.0 - $color['a'])),
            'a' => 1.0,
        ];
    }

    /**
     * @param array{r: int, g: int, b: int, a: float} $color
     */
    private static function formatHex(array $color): string
    {
        return sprintf('#%02x%02x%02x', $color['r'], $color['g'], $color['b']);
    }

    /**
     * @param array{r: int, g: int, b: int, a: float} $color
     */
    private static function luminanceRgb(array $color): float
    {
        $r = self::srgbByteToLinear($color['r']);
        $g = self::srgbByteToLinear($color['g']);
        $b = self::srgbByteToLinear($color['b']);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private static function ratioFromLuminance(float $a, float $b): float
    {
        $lighter = max($a, $b);
        $darker = min($a, $b);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private static function srgbByteToLinear(int $byte): float
    {
        $s = $byte / 255.0;

        return $s <= 0.04045 ? ($s / 12.92) : ((($s + 0.055) / 1.055) ** 2.4);
    }

    /**
     * @param list<string> $allowed
     */
    private static function assertIn(string $field, string $value, array $allowed): void
    {
        if (!\in_array($value, $allowed, true)) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid %s "%s". Allowed values: %s.',
                $field,
                $value,
                implode(', ', $allowed),
            ));
        }
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string>         $allowedKeys
     */
    private static function assertAllowedKeys(string $section, array $input, array $allowedKeys): void
    {
        foreach (array_keys($input) as $key) {
            if (!\in_array($key, $allowedKeys, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'Unknown key "%s" in %s. Allowed keys: %s.',
                    (string) $key,
                    $section,
                    implode(', ', $allowedKeys),
                ));
            }
        }
    }

    /**
     * @param array<string, mixed> $spec
     * @param list<string>         $allowedKeys
     *
     * @return array<string, mixed>
     */
    private static function extractSection(array $spec, string $name, array $allowedKeys): array
    {
        if (!\array_key_exists($name, $spec)) {
            return [];
        }

        $section = $spec[$name];
        if (!\is_array($section)) {
            throw new \InvalidArgumentException(sprintf('Theme section "%s" must be an object.', $name));
        }

        self::assertAllowedKeys($name, $section, $allowedKeys);

        return $section;
    }

    /**
     * @param array<string, mixed> $section
     */
    private static function stringField(array $section, string $key, string $default): string
    {
        if (!\array_key_exists($key, $section)) {
            return $default;
        }

        if (!\is_string($section[$key])) {
            throw new \InvalidArgumentException(sprintf('Theme field "%s" must be a string.', $key));
        }

        return $section[$key];
    }
}
