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

namespace Milpa\Live\Expressions;

/**
 * Strict URL allowlist sanitizer for dynamic UI links and navigation targets.
 *
 * Permits only relative root paths (`/…`, excluding protocol-relative `//…`), same-document
 * fragments (`#…`), query-only links (`?…`), and explicit `https:`, `http:`, or `mailto:` URLs.
 * Refuses control characters, backslashes, and executable or opaque schemes (`javascript:`,
 * `data:`, `vbscript:`, `file:`).
 */
final class SafeUrl
{
    /**
     * Returns the trimmed safe URL, or `null` if the input violates the allowlist.
     */
    public static function sanitize(string $url): ?string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        // Reject ASCII control characters (including CR, LF, TAB, NUL, DEL) and backslashes.
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $trimmed) === 1) {
            return null;
        }

        // Relative root paths (single leading slash, never protocol-relative //).
        if (str_starts_with($trimmed, '/')) {
            return str_starts_with($trimmed, '//') ? null : $trimmed;
        }

        // Same-document fragment or query-only link.
        if (str_starts_with($trimmed, '#') || str_starts_with($trimmed, '?')) {
            return $trimmed;
        }

        $colonPos = strpos($trimmed, ':');
        if ($colonPos === false) {
            return null;
        }

        $scheme = strtolower(substr($trimmed, 0, $colonPos));
        if ($scheme === 'https' || $scheme === 'http') {
            $parsed = parse_url($trimmed);
            if (!\is_array($parsed) || !isset($parsed['host']) || $parsed['host'] === '') {
                return null;
            }

            return $trimmed;
        }

        if ($scheme === 'mailto') {
            $recipient = substr($trimmed, $colonPos + 1);
            if ($recipient === '' || preg_match('/\s/', $recipient) === 1 || !str_contains($recipient, '@')) {
                return null;
            }

            return $trimmed;
        }

        return null;
    }

    /**
     * Reports whether a URL passes {@see sanitize()}.
     */
    public static function isSafe(string $url): bool
    {
        return self::sanitize($url) !== null;
    }
}
