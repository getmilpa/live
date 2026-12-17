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

namespace Milpa\Live\Formatting;

/**
 * Deterministic, side-effect-free value formatter over the closed {@see FormatterId} vocabulary.
 *
 * Formats raw domain values (currency amounts, ratios, timestamps, status codes, masked secrets)
 * into plain display strings without relying on process-wide locale state or dynamic evaluation.
 */
final class ValueFormatter
{
    /** @var array<string, string> */
    private const CURRENCY_SYMBOLS = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'MXN' => 'MX$',
        'CAD' => 'CA$',
        'JPY' => '¥',
        'BRL' => 'R$',
        'ARS' => 'AR$',
        'COP' => 'CO$',
    ];

    /**
     * Formats a raw value using a declared formatter ID and explicit option map.
     *
     * @param array<string, mixed> $options
     *
     * @throws \InvalidArgumentException When the formatter name is not part of {@see FormatterId}.
     */
    public static function format(mixed $value, FormatterId|string $formatter, array $options = []): string
    {
        $id = $formatter instanceof FormatterId ? $formatter : FormatterId::tryFrom($formatter);
        if ($id === null) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown formatter "%s". Allowed formatters: %s.',
                $formatter,
                implode(', ', FormatterId::names()),
            ));
        }

        return match ($id) {
            FormatterId::Currency => self::formatCurrency($value, $options),
            FormatterId::Number => self::formatNumber($value, $options),
            FormatterId::Percent => self::formatPercent($value, $options),
            FormatterId::Date => self::formatDate($value, $options, 'Y-m-d'),
            FormatterId::Datetime => self::formatDate($value, $options, 'Y-m-d H:i'),
            FormatterId::Truncate => self::formatTruncate($value, $options),
            FormatterId::BadgeMap => self::formatBadgeMap($value, $options),
            FormatterId::Fallback => self::formatFallback($value, $options),
            FormatterId::Plural => self::formatPlural($value, $options),
            FormatterId::Mask => self::formatMask($value, $options),
            FormatterId::Upper => mb_strtoupper(self::stringify($value), 'UTF-8'),
            FormatterId::Lower => mb_strtolower(self::stringify($value), 'UTF-8'),
        };
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatCurrency(mixed $value, array $options): string
    {
        $numeric = self::toFloat($value);
        if ($numeric === null) {
            return self::optionString($options, 'fallback', '—');
        }

        $code = strtoupper(self::optionString($options, 'currency', 'USD'));
        $decimals = self::clampInt($options['decimals'] ?? 2, 0, 6);
        $decimalSep = self::optionString($options, 'decimalSep', '.');
        $thousandsSep = self::optionString($options, 'thousandsSep', ',');
        $symbol = self::optionString($options, 'symbol', self::CURRENCY_SYMBOLS[$code] ?? ($code . ' '));
        $position = self::optionString($options, 'symbolPosition', 'prefix');

        $divisor = self::toFloat($options['divisor'] ?? null);
        if ($divisor !== null && $divisor > 0.0) {
            $numeric /= $divisor;
        } elseif (($options['minorUnits'] ?? false) === true && $decimals > 0) {
            $numeric /= (float) (10 ** $decimals);
        }

        $negative = $numeric < 0;
        $formatted = number_format(abs($numeric), $decimals, $decimalSep, $thousandsSep);
        $sign = $negative ? '-' : '';

        return $position === 'suffix'
            ? $sign . $formatted . ' ' . trim($symbol)
            : $sign . $symbol . $formatted;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatNumber(mixed $value, array $options): string
    {
        $numeric = self::toFloat($value);
        if ($numeric === null) {
            return self::optionString($options, 'fallback', '—');
        }

        $decimals = self::clampInt($options['decimals'] ?? 0, 0, 6);
        $decimalSep = self::optionString($options, 'decimalSep', '.');
        $thousandsSep = self::optionString($options, 'thousandsSep', ',');
        $prefix = self::optionString($options, 'prefix', '');
        $suffix = self::optionString($options, 'suffix', '');

        return $prefix . number_format($numeric, $decimals, $decimalSep, $thousandsSep) . $suffix;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatPercent(mixed $value, array $options): string
    {
        $numeric = self::toFloat($value);
        if ($numeric === null) {
            return self::optionString($options, 'fallback', '—');
        }

        $scale = self::optionString($options, 'scale', 'ratio');
        $percent = $scale === 'percent' ? $numeric : $numeric * 100.0;
        $decimals = self::clampInt($options['decimals'] ?? 1, 0, 4);
        $decimalSep = self::optionString($options, 'decimalSep', '.');
        $thousandsSep = self::optionString($options, 'thousandsSep', ',');
        $showSign = ($options['showSign'] ?? false) === true;

        $prefix = ($showSign && $percent > 0) ? '+' : '';

        return $prefix . number_format($percent, $decimals, $decimalSep, $thousandsSep) . '%';
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatDate(mixed $value, array $options, string $defaultFormat): string
    {
        $fallback = self::optionString($options, 'fallback', '');
        $format = self::optionString($options, 'format', $defaultFormat);
        $timezoneName = self::optionString($options, 'timezone', 'UTC');

        try {
            $timezone = new \DateTimeZone($timezoneName);
        } catch (\Throwable) {
            $timezone = new \DateTimeZone('UTC');
        }

        $instant = null;
        if ($value instanceof \DateTimeInterface) {
            $instant = \DateTimeImmutable::createFromInterface($value);
        } elseif (\is_int($value)) {
            $instant = (new \DateTimeImmutable('@' . $value));
        } elseif (\is_string($value) && trim($value) !== '') {
            try {
                $instant = new \DateTimeImmutable(trim($value), $timezone);
            } catch (\Throwable) {
                return $fallback;
            }
        }

        if ($instant === null) {
            return $fallback;
        }

        return $instant->setTimezone($timezone)->format($format);
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatTruncate(mixed $value, array $options): string
    {
        $text = self::stringify($value);
        $max = self::clampInt($options['max'] ?? 80, 1, 10000);
        $suffix = self::optionString($options, 'suffix', '…');

        if (mb_strlen($text, 'UTF-8') <= $max) {
            return $text;
        }

        $suffixLen = mb_strlen($suffix, 'UTF-8');
        if ($suffixLen >= $max) {
            return mb_substr($text, 0, $max, 'UTF-8');
        }

        return rtrim(mb_substr($text, 0, $max - $suffixLen, 'UTF-8')) . $suffix;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatBadgeMap(mixed $value, array $options): string
    {
        $key = self::stringify($value);
        $map = \is_array($options['map'] ?? null) ? $options['map'] : [];
        if (\array_key_exists($key, $map) && \is_scalar($map[$key])) {
            return (string) $map[$key];
        }

        if (\array_key_exists('default', $options) && \is_scalar($options['default'])) {
            return (string) $options['default'];
        }

        return $key;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatFallback(mixed $value, array $options): string
    {
        $default = self::optionString($options, 'text', '—');
        if ($value === null || $value === '' || $value === []) {
            return $default;
        }

        $text = self::stringify($value);

        return trim($text) === '' ? $default : $text;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatPlural(mixed $value, array $options): string
    {
        $numeric = self::toFloat($value);
        $count = $numeric !== null ? $numeric : 0.0;
        $countLabel = floor($count) === $count ? (string) (int) $count : (string) $count;

        $one = self::optionString($options, 'one', 'item');
        $other = self::optionString($options, 'other', 'items');
        $zero = \array_key_exists('zero', $options) && \is_scalar($options['zero'])
            ? (string) $options['zero']
            : null;

        $usingZero = $count == 0.0 && $zero !== null;
        if ($usingZero) {
            $template = $zero;
        } elseif (abs($count) == 1.0) {
            $template = $one;
        } else {
            $template = $other;
        }

        if (str_contains($template, '{count}')) {
            return str_replace('{count}', $countLabel, $template);
        }

        $includeCount = \array_key_exists('includeCount', $options)
            ? $options['includeCount'] === true
            : !$usingZero;

        return $includeCount ? $countLabel . ' ' . $template : $template;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatMask(mixed $value, array $options): string
    {
        $text = self::stringify($value);
        $len = mb_strlen($text, 'UTF-8');
        if ($len === 0) {
            return '';
        }

        $keepStart = self::clampInt($options['keepStart'] ?? 0, 0, 64);
        $keepEnd = self::clampInt($options['keepEnd'] ?? 4, 0, 64);
        $char = self::optionString($options, 'char', '•');
        if ($char === '') {
            $char = '•';
        }
        $maskGlyph = mb_substr($char, 0, 1, 'UTF-8');

        if ($len <= $keepStart + $keepEnd) {
            return str_repeat($maskGlyph, max(4, $len));
        }

        $prefix = $keepStart > 0 ? mb_substr($text, 0, $keepStart, 'UTF-8') : '';
        $suffix = $keepEnd > 0 ? mb_substr($text, -$keepEnd, null, 'UTF-8') : '';
        $hiddenCount = $len - $keepStart - $keepEnd;

        return $prefix . str_repeat($maskGlyph, $hiddenCount) . $suffix;
    }

    private static function toFloat(mixed $value): ?float
    {
        if (\is_int($value) || \is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        if (\is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '' && is_numeric($trimmed)) {
                $float = (float) $trimmed;

                return is_finite($float) ? $float : null;
            }
        }

        return null;
    }

    private static function stringify(mixed $value): string
    {
        if (\is_string($value)) {
            return $value;
        }
        if (\is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (\is_int($value) || \is_float($value)) {
            return (string) $value;
        }

        return '';
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function optionString(array $options, string $key, string $default): string
    {
        $val = $options[$key] ?? null;

        return \is_scalar($val) ? (string) $val : $default;
    }

    private static function clampInt(mixed $value, int $min, int $max): int
    {
        $int = \is_numeric($value) ? (int) $value : $min;

        return max($min, min($max, $int));
    }
}
