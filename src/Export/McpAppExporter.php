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

namespace Milpa\Live\Export;

use Milpa\Live\ValueObjects\ChildNode;

/**
 * Opt-in MCP Apps (SEP-1865) exporter rendering a validated {@see ChildNode} tree into a
 * self-contained `ui://milpa/<screen>` HTML resource (`text/html;profile=mcp-app`) with strict
 * zero-script CSP metadata, zero cookies, zero live-boot envelopes, and strict HTML escaping.
 */
final class McpAppExporter
{
    /**
     * Exports `$root` as an {@see McpAppResource} suitable for MCP `resources/list` and `resources/read`.
     *
     * @param string       $screenId        lowercase screen identifier (`[a-z0-9][a-z0-9._-]{0,63}`)
     * @param string       $title           document title
     * @param ChildNode    $root            validated declarative UI tree
     * @param list<string> $connectDomains  explicitly allowed `https://` connect origins
     * @param list<string> $resourceDomains explicitly allowed `https://` resource origins
     * @param bool         $prefersBorder   host frame hint
     *
     * @throws \InvalidArgumentException when `$screenId`, `$title`, or any origin fails validation
     */
    public static function export(
        string $screenId,
        string $title,
        ChildNode $root,
        array $connectDomains = [],
        array $resourceDomains = [],
        bool $prefersBorder = true,
    ): McpAppResource {
        if (preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/', $screenId) !== 1) {
            throw new \InvalidArgumentException('MCP App screenId must match /^[a-z0-9][a-z0-9._-]{0,63}$/.');
        }

        $cleanTitle = trim($title);
        if ($cleanTitle === '' || preg_match('/[\x00-\x1f\x7f]/', $title) === 1) {
            throw new \InvalidArgumentException('MCP App title must be a non-empty printable string.');
        }

        $cleanConnect = self::validateHttpsOrigins($connectDomains, 'connectDomains');
        $cleanResources = self::validateHttpsOrigins($resourceDomains, 'resourceDomains');

        $cspParts = [
            "default-src 'none'",
            "script-src 'none'",
            "object-src 'none'",
            "base-uri 'none'",
            'connect-src ' . ($cleanConnect === [] ? "'none'" : implode(' ', $cleanConnect)),
            'img-src ' . ($cleanResources === [] ? "'none'" : implode(' ', $cleanResources)),
            'style-src ' . ($cleanResources === [] ? "'none'" : implode(' ', $cleanResources)),
        ];

        $body = self::renderNode($root);
        $cspValue = htmlspecialchars(implode('; ', $cspParts), \ENT_COMPAT | \ENT_SUBSTITUTE, 'UTF-8');
        $html = "<!DOCTYPE html>\n"
            . "<html lang=\"en\">\n"
            . "<head>\n"
            . "<meta charset=\"utf-8\">\n"
            . '<meta http-equiv="Content-Security-Policy" content="' . $cspValue . "\">\n"
            . '<title>' . self::esc($cleanTitle) . "</title>\n"
            . "</head>\n"
            . "<body>\n"
            . '<main data-milpa-mcp-app="' . self::esc($screenId) . '">' . $body . "</main>\n"
            . "</body>\n"
            . "</html>\n";

        return new McpAppResource(
            uri: 'ui://milpa/' . $screenId,
            name: $cleanTitle,
            html: $html,
            connectDomains: $cleanConnect,
            resourceDomains: $cleanResources,
            prefersBorder: $prefersBorder,
        );
    }

    private static function renderNode(ChildNode $node): string
    {
        $childrenHtml = implode('', array_map(self::renderNode(...), $node->children));
        $p = $node->props;

        return match ($node->component) {
            'stack' => '<div data-component="stack" data-direction="'
                . self::esc((string) ($p['direction'] ?? 'vertical')) . '">' . $childrenHtml . '</div>',
            'heading' => '<h2>' . self::esc(self::firstScalar($p, 'text', 'label', 'title')) . '</h2>',
            'badge' => '<span data-component="badge">' . self::esc(self::firstScalar($p, 'text', 'label', 'value')) . '</span>',
            'text' => '<p>' . self::esc(self::firstScalar($p, 'text', 'value', 'label')) . '</p>',
            'callout', 'panel', 'metric-card', 'disclosure' => '<section data-component="' . self::esc($node->component) . '">'
                . ($childrenHtml !== '' ? $childrenHtml : '<p>' . self::esc(self::firstScalar($p, 'title', 'body', 'message', 'value')) . '</p>')
                . '</section>',
            'button', 'action' => '<button type="button" data-action="'
                . self::esc(self::firstScalar($p, 'action', 'invokes', 'name')) . '">'
                . self::esc(self::firstScalar($p, 'label', 'text', 'action')) . '</button>',
            'divider' => '<hr>',
            default => '<div data-component="' . self::esc($node->component) . '">'
                . self::esc(self::firstScalar($p, 'label', 'text', 'value'))
                . $childrenHtml . '</div>',
        };
    }

    /**
     * @param list<string> $origins
     *
     * @return list<string>
     */
    private static function validateHttpsOrigins(array $origins, string $label): array
    {
        $clean = [];
        foreach ($origins as $origin) {
            if (preg_match('/[\x00-\x1f\x7f\s;,]/', $origin) === 1) {
                throw new \InvalidArgumentException(\sprintf('MCP App %s entry contains forbidden characters: %s', $label, $origin));
            }
            $trimmed = rtrim(trim($origin), '/');
            if (preg_match('#^https://[a-zA-Z0-9.-]+(?::\d{1,5})?$#', $trimmed) !== 1) {
                throw new \InvalidArgumentException(\sprintf('MCP App %s requires explicit https:// origin without wildcards: %s', $label, $origin));
            }
            $clean[] = strtolower($trimmed);
        }
        $clean = array_values(array_unique($clean));
        sort($clean, \SORT_STRING);

        return $clean;
    }

    /**
     * @param array<string, mixed> $props
     */
    private static function firstScalar(array $props, string ...$keys): string
    {
        foreach ($keys as $key) {
            $v = $props[$key] ?? null;
            if (\is_scalar($v)) {
                return (string) $v;
            }
        }

        return '';
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}
