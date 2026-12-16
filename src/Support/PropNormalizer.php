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

namespace Milpa\Live\Support;

/**
 * Shared prop normalization helpers for live components (greenhouse decisions/0650).
 *
 * Consolidates boolean HTML-attribute parsing and select/option list normalization so form,
 * autocomplete, and dashboard components share one consistent rule instead of per-class copies.
 */
final class PropNormalizer
{
    /** Default truthy HTML/prop string tokens. */
    private const DEFAULT_TRUTHY = ['', '1', 'true', 'yes', 'on'];

    /**
     * Normalizes a mixed prop value (bool, HTML attribute string, or scalar) into a strict boolean.
     *
     * @param list<string> $extraTruthy Additional lowercase string tokens accepted as true (e.g. `['multiple']`).
     */
    public static function bool(mixed $value, array $extraTruthy = []): bool
    {
        if (\is_bool($value)) {
            return $value;
        }

        if (\is_string($value)) {
            $truthy = $extraTruthy === [] ? self::DEFAULT_TRUTHY : [...self::DEFAULT_TRUTHY, ...$extraTruthy];

            return \in_array(strtolower($value), $truthy, true);
        }

        return (bool) $value;
    }

    /**
     * Normalizes an `options` prop (array or JSON-encoded string, list of objects or value=>label map)
     * into a canonical list of `{value, label, disabled}` rows.
     *
     * @return list<array{value: string, label: string, disabled: bool}>
     */
    public static function options(mixed $raw): array
    {
        if (\is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = \is_array($decoded) ? $decoded : [];
        }

        if (!\is_array($raw)) {
            return [];
        }

        $options = [];
        foreach ($raw as $key => $option) {
            if (\is_array($option)) {
                $options[] = [
                    'value' => (string) ($option['value'] ?? $key),
                    'label' => (string) ($option['label'] ?? $option['value'] ?? $key),
                    'disabled' => self::bool($option['disabled'] ?? false, ['disabled']),
                ];
                continue;
            }

            if (\is_scalar($option)) {
                $options[] = [
                    'value' => (string) $key,
                    'label' => (string) $option,
                    'disabled' => false,
                ];
            }
        }

        return $options;
    }
}
