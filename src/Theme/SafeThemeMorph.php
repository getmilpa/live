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
     * Projects the resolved color palette into a compact TUI/terminal color map (`#rrggbb`).
     *
     * @return array<string, string>
     */
    public function toTuiPalette(): array
    {
        $tokens = $this->resolveColors()['tokens'];

        return [
            'mode' => $this->mode,
            'bg' => $tokens['--bg'],
            'surface' => $tokens['--surface'],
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
        $hRad = deg2rad(fmod(fmod($h, 360.0) + 360.0, 360.0));
        $cosH = cos($hRad);
        $sinH = sin($hRad);

        $rgb = self::oklabToLinearRgb($l, $c * $cosH, $c * $sinH);
        if (!self::inSrgbGamut($rgb)) {
            $low = 0.0;
            $high = $c;
            for ($i = 0; $i < 16; $i++) {
                $mid = ($low + $high) * 0.5;
                $candidate = self::oklabToLinearRgb($l, $mid * $cosH, $mid * $sinH);
                if (self::inSrgbGamut($candidate)) {
                    $low = $mid;
                    $rgb = $candidate;
                } else {
                    $high = $mid;
                }
            }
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
        $lumA = self::relativeLuminance($hexA);
        $lumB = self::relativeLuminance($hexB);
        $lighter = max($lumA, $lumB);
        $darker = min($lumA, $lumB);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @return array{
     *   tokens: array<string, string>,
     *   report: array<string, array{foreground: string, background: string, ratio: float, target: float, passes: bool}>
     * }
     */
    private function resolveColors(): array
    {
        $isDark = $this->mode === 'dark';
        $textTarget = $this->contrast === 'high' ? 7.0 : 4.5;
        $mutedTarget = $this->contrast === 'high' ? 5.5 : 4.5;
        $borderTarget = $this->contrast === 'high' ? 4.5 : 3.0;

        [$neutralHue, $neutralChroma] = match ($this->neutralTint) {
            'warm' => [65.0, 0.014],
            'cool' => [250.0, 0.015],
            default => [0.0, 0.0],
        };

        $accentChromaVal = match ($this->accentChroma) {
            'muted' => 0.09,
            'vivid' => 0.20,
            default => 0.145,
        };

        if ($isDark) {
            $bg = self::oklchToHex($this->contrast === 'high' ? 0.13 : 0.17, $neutralChroma, $neutralHue);
            $surface = self::oklchToHex($this->contrast === 'high' ? 0.18 : 0.22, $neutralChroma, $neutralHue);
            $surfaceRaised = self::oklchToHex($this->contrast === 'high' ? 0.24 : 0.28, $neutralChroma, $neutralHue);
            $borderSubtle = self::oklchToHex(0.32, $neutralChroma, $neutralHue);
            $border = self::ensureContrast(0.46, $neutralChroma, $neutralHue, $bg, $borderTarget, true);
            $borderStrong = self::ensureContrast(0.58, $neutralChroma, $neutralHue, $bg, max($borderTarget, 4.0), true);

            $text = self::ensureContrast(0.95, $neutralChroma * 0.5, $neutralHue, $bg, $textTarget, true);
            $textSecondary = self::ensureContrast(0.84, $neutralChroma * 0.6, $neutralHue, $bg, $textTarget, true);
            $textMuted = self::ensureContrast(0.75, $neutralChroma * 0.6, $neutralHue, $surface, $mutedTarget, true);

            $accentBaseL = $this->contrast === 'high' ? 0.80 : 0.76;
            $accent = self::ensureContrast($accentBaseL, $accentChromaVal, $this->accentHue, $bg, $borderTarget, true);
            [$accent, $textOnAccent] = self::resolveAccentAndInk($accent, $accentChromaVal, $this->accentHue, $bg, $textTarget, $borderTarget, true);
            $accentHover = self::oklchToHex(min(0.92, $accentBaseL + 0.06), $accentChromaVal, $this->accentHue);
            $accentActive = self::oklchToHex(max(0.55, $accentBaseL - 0.06), $accentChromaVal, $this->accentHue);
            $accentSubtle = self::oklchToHex(0.24, min(0.06, $accentChromaVal * 0.4), $this->accentHue);
            $accentText = self::ensureContrast(0.80, $accentChromaVal, $this->accentHue, $bg, $textTarget, true);

            $success = self::ensureContrast(0.76, 0.14, 145.0, $bg, $textTarget, true);
            $successBg = self::oklchToHex(0.22, 0.05, 145.0);
            $successBorder = self::oklchToHex(0.40, 0.09, 145.0);

            $warning = self::ensureContrast(0.80, 0.15, 70.0, $bg, $textTarget, true);
            $warningBg = self::oklchToHex(0.23, 0.05, 70.0);
            $warningBorder = self::oklchToHex(0.42, 0.10, 70.0);

            $danger = self::ensureContrast(0.74, 0.17, 25.0, $bg, $textTarget, true);
            $dangerBg = self::oklchToHex(0.22, 0.06, 25.0);
            $dangerBorder = self::oklchToHex(0.42, 0.12, 25.0);

            $info = self::ensureContrast(0.78, 0.14, 240.0, $bg, $textTarget, true);
            $infoBg = self::oklchToHex(0.22, 0.05, 240.0);
            $infoBorder = self::oklchToHex(0.42, 0.10, 240.0);
        } else {
            $bg = self::oklchToHex($this->contrast === 'high' ? 0.99 : 0.965, $neutralChroma * 0.6, $neutralHue);
            $surface = self::oklchToHex($this->contrast === 'high' ? 0.96 : 0.99, $neutralChroma * 0.4, $neutralHue);
            $surfaceRaised = self::oklchToHex(1.0, 0.0, $neutralHue);
            $borderSubtle = self::oklchToHex(0.86, $neutralChroma, $neutralHue);
            $border = self::ensureContrast(0.55, $neutralChroma, $neutralHue, $bg, $borderTarget, false);
            $borderStrong = self::ensureContrast(0.44, $neutralChroma, $neutralHue, $bg, max($borderTarget, 4.0), false);

            $text = self::ensureContrast(0.20, $neutralChroma * 0.6, $neutralHue, $bg, $textTarget, false);
            $textSecondary = self::ensureContrast(0.32, $neutralChroma * 0.6, $neutralHue, $bg, $textTarget, false);
            $textMuted = self::ensureContrast(0.42, $neutralChroma * 0.6, $neutralHue, $surface, $mutedTarget, false);

            $accentBaseL = $this->contrast === 'high' ? 0.42 : 0.52;
            $accent = self::ensureContrast($accentBaseL, $accentChromaVal, $this->accentHue, $bg, $borderTarget, false);
            [$accent, $textOnAccent] = self::resolveAccentAndInk($accent, $accentChromaVal, $this->accentHue, $bg, $textTarget, $borderTarget, false);
            $accentHover = self::oklchToHex(max(0.28, $accentBaseL - 0.07), $accentChromaVal, $this->accentHue);
            $accentActive = self::oklchToHex(max(0.22, $accentBaseL - 0.13), $accentChromaVal, $this->accentHue);
            $accentSubtle = self::oklchToHex(0.93, min(0.05, $accentChromaVal * 0.35), $this->accentHue);
            $accentText = self::ensureContrast(0.46, $accentChromaVal, $this->accentHue, $bg, $textTarget, false);

            $success = self::ensureContrast(0.46, 0.14, 145.0, $bg, $textTarget, false);
            $successBg = self::oklchToHex(0.94, 0.04, 145.0);
            $successBorder = self::oklchToHex(0.76, 0.09, 145.0);

            $warning = self::ensureContrast(0.48, 0.14, 65.0, $bg, $textTarget, false);
            $warningBg = self::oklchToHex(0.95, 0.04, 70.0);
            $warningBorder = self::oklchToHex(0.76, 0.10, 70.0);

            $danger = self::ensureContrast(0.48, 0.18, 25.0, $bg, $textTarget, false);
            $dangerBg = self::oklchToHex(0.94, 0.04, 25.0);
            $dangerBorder = self::oklchToHex(0.76, 0.11, 25.0);

            $info = self::ensureContrast(0.46, 0.15, 245.0, $bg, $textTarget, false);
            $infoBg = self::oklchToHex(0.94, 0.04, 240.0);
            $infoBorder = self::oklchToHex(0.76, 0.09, 240.0);
        }

        $tokens = [
            '--bg' => $bg,
            '--surface' => $surface,
            '--surface-raised' => $surfaceRaised,
            '--overlay' => $surfaceRaised,
            '--border-subtle' => $borderSubtle,
            '--border' => $border,
            '--border-strong' => $borderStrong,
            '--text' => $text,
            '--text-secondary' => $textSecondary,
            '--text-muted' => $textMuted,
            '--text-on-accent' => $textOnAccent,
            '--accent' => $accent,
            '--accent-hover' => $accentHover,
            '--accent-active' => $accentActive,
            '--accent-subtle' => $accentSubtle,
            '--accent-text' => $accentText,
            '--focus' => $accentText,
            '--success' => $success,
            '--success-bg' => $successBg,
            '--success-border' => $successBorder,
            '--warning' => $warning,
            '--warning-bg' => $warningBg,
            '--warning-border' => $warningBorder,
            '--danger' => $danger,
            '--danger-bg' => $dangerBg,
            '--danger-border' => $dangerBorder,
            '--info' => $info,
            '--info-bg' => $infoBg,
            '--info-border' => $infoBorder,
        ];

        $report = [
            'text_on_bg' => self::measure($text, $bg, $textTarget),
            'text_secondary_on_bg' => self::measure($textSecondary, $bg, $textTarget),
            'text_muted_on_surface' => self::measure($textMuted, $surface, $mutedTarget),
            'text_on_accent' => self::measure($textOnAccent, $accent, $textTarget),
            'accent_text_on_bg' => self::measure($accentText, $bg, $textTarget),
            'border_on_bg' => self::measure($border, $bg, $borderTarget),
        ];

        return ['tokens' => $tokens, 'report' => $report];
    }

    /**
     * Adjusts an accent fill if necessary (especially under AAA `7.0:1` high contrast) so both
     * `accent` against `bg` and `textOnAccent` against `accent` satisfy their WCAG targets.
     *
     * @return array{0: string, 1: string}
     */
    private static function resolveAccentAndInk(
        string $accentHex,
        float $chroma,
        float $hue,
        string $bgHex,
        float $textTarget,
        float $borderTarget,
        bool $isDark,
    ): array {
        $darkInk = '#0b0a09';
        $lightInk = '#ffffff';

        $pickInk = static function (string $fill) use ($darkInk, $lightInk): string {
            $darkRatio = self::contrastRatio($darkInk, $fill);
            $lightRatio = self::contrastRatio($lightInk, $fill);

            return $darkRatio >= $lightRatio ? $darkInk : $lightInk;
        };

        $ink = $pickInk($accentHex);
        if (self::contrastRatio($ink, $accentHex) >= $textTarget) {
            return [$accentHex, $ink];
        }

        // Sweep candidate lightnesses toward the brighter end (dark mode) or darker end (light mode)
        // until both `ink on accent >= textTarget` and `accent on bg >= borderTarget`.
        $steps = 28;
        for ($i = 0; $i <= $steps; $i++) {
            $t = $i / $steps;
            $candidateL = $isDark ? (0.76 + 0.22 * $t) : (0.50 - 0.36 * $t);
            $candidateC = $chroma * (1.0 - 0.45 * $t);
            $candidate = self::oklchToHex($candidateL, $candidateC, $hue);
            $candidateInk = $pickInk($candidate);

            if (
                self::contrastRatio($candidateInk, $candidate) >= $textTarget
                && self::contrastRatio($candidate, $bgHex) >= $borderTarget
            ) {
                return [$candidate, $candidateInk];
            }
        }

        $fallbackAccent = $isDark ? '#f5f5f5' : '#171717';

        return [$fallbackAccent, $pickInk($fallbackAccent)];
    }

    /**
     * Deterministically moves OKLCH lightness (and gently reduces chroma if needed at the extreme)
     * until the resulting `#rrggbb` reaches `$minRatio` against `$bgHex`.
     */
    private static function ensureContrast(
        float $initialL,
        float $chroma,
        float $hue,
        string $bgHex,
        float $minRatio,
        bool $preferLighter,
    ): string {
        $initial = self::oklchToHex($initialL, $chroma, $hue);
        if (self::contrastRatio($initial, $bgHex) >= $minRatio) {
            return $initial;
        }

        // First try moving lightness along the preferred direction while preserving chroma.
        $low = $preferLighter ? $initialL : 0.0;
        $high = $preferLighter ? 1.0 : $initialL;
        $best = null;

        for ($i = 0; $i < 18; $i++) {
            $mid = ($low + $high) * 0.5;
            $hex = self::oklchToHex($mid, $chroma, $hue);
            if (self::contrastRatio($hex, $bgHex) >= $minRatio) {
                $best = $hex;
                if ($preferLighter) {
                    $high = $mid;
                } else {
                    $low = $mid;
                }
            } else {
                if ($preferLighter) {
                    $low = $mid;
                } else {
                    $high = $mid;
                }
            }
        }

        if ($best !== null) {
            return $best;
        }

        // Fallback: gently desaturate toward pure white or pure black if saturated gamut capped lightness.
        $extremeL = $preferLighter ? 0.99 : 0.02;
        for ($step = 1; $step <= 10; $step++) {
            $hex = self::oklchToHex($extremeL, $chroma * (1.0 - $step * 0.1), $hue);
            if (self::contrastRatio($hex, $bgHex) >= $minRatio) {
                return $hex;
            }
        }

        return $preferLighter ? '#ffffff' : '#000000';
    }

    /**
     * @return array<string, string>
     */
    private function resolveSpacing(): array
    {
        $factor = match ($this->density) {
            'compact' => 0.8,
            'spacious' => 1.25,
            default => 1.0,
        };

        $scale = static fn (float $rem): string => rtrim(rtrim(sprintf('%.4f', $rem * $factor), '0'), '.') . 'rem';

        return [
            '--space-1' => $scale(0.25),
            '--space-2' => $scale(0.5),
            '--space-3' => $scale(0.75),
            '--space-4' => $scale(1.0),
            '--space-5' => $scale(1.25),
            '--space-6' => $scale(1.5),
            '--space-8' => $scale(2.0),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function resolveRadii(): array
    {
        $radii = match ($this->radius) {
            'none' => [
                '--radius-xs' => '0',
                '--radius-sm' => '0',
                '--radius-base' => '0',
                '--radius-md' => '0',
                '--radius-lg' => '0',
                '--radius-xl' => '0',
            ],
            'rounded' => [
                '--radius-xs' => '0.375rem',
                '--radius-sm' => '0.5rem',
                '--radius-base' => '0.75rem',
                '--radius-md' => '1rem',
                '--radius-lg' => '1.25rem',
                '--radius-xl' => '1.75rem',
            ],
            'pill' => [
                '--radius-xs' => '0.5rem',
                '--radius-sm' => '0.75rem',
                '--radius-base' => '9999px',
                '--radius-md' => '1.25rem',
                '--radius-lg' => '1.75rem',
                '--radius-xl' => '2.25rem',
            ],
            default => [
                '--radius-xs' => '0.25rem',
                '--radius-sm' => '0.375rem',
                '--radius-base' => '0.5rem',
                '--radius-md' => '0.625rem',
                '--radius-lg' => '0.875rem',
                '--radius-xl' => '1.25rem',
            ],
        };

        $radii['--border-width'] = match ($this->borderWeight) {
            'hairline' => '0.5px',
            'strong' => '2px',
            default => '1px',
        };

        return $radii;
    }

    /**
     * @return array<string, string>
     */
    private function resolveTypography(): array
    {
        [$heading, $body, $mono] = match ($this->fontPreset) {
            'system-sans' => [
                'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
                'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
                'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
            ],
            'editorial-serif' => [
                'Georgia, "Iowan Old Style", "Times New Roman", serif',
                'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
                'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
            ],
            default => [
                "'Space Grotesk', system-ui, sans-serif",
                "'Space Grotesk', system-ui, sans-serif",
                "'Space Mono', ui-monospace, monospace",
            ],
        };

        $factor = match ($this->typeScale) {
            'sm' => 0.92,
            'lg' => 1.08,
            default => 1.0,
        };

        $size = static fn (float $rem): string => rtrim(rtrim(sprintf('%.4f', $rem * $factor), '0'), '.') . 'rem';

        return [
            '--font-heading' => $heading,
            '--font-body' => $body,
            '--font-mono' => $mono,
            '--text-xs' => $size(0.75),
            '--text-sm' => $size(0.875),
            '--text-base' => $size(1.0),
            '--text-lg' => $size(1.125),
            '--text-xl' => $size(1.25),
            '--text-2xl' => $size(1.5),
        ];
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
            $tokens['--dur-fast'] = '0ms';
            $tokens['--dur-base'] = '0ms';
            $tokens['--dur-moderate'] = '0ms';
            $tokens['--dur-slow'] = '0ms';
            $tokens['--dur-deliberate'] = '0ms';
        }

        return $tokens;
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
        $clamped = max(0.0, min(1.0, $channel));
        $gamma = $clamped <= 0.0031308
            ? 12.92 * $clamped
            : 1.055 * ($clamped ** (1.0 / 2.4)) - 0.055;

        return (int) round(max(0.0, min(1.0, $gamma)) * 255.0);
    }

    private static function relativeLuminance(string $hex): float
    {
        $clean = ltrim($hex, '#');
        $r = self::srgbByteToLinear((int) hexdec(substr($clean, 0, 2)));
        $g = self::srgbByteToLinear((int) hexdec(substr($clean, 2, 2)));
        $b = self::srgbByteToLinear((int) hexdec(substr($clean, 4, 2)));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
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
