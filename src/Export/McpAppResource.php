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

/**
 * Immutable MCP Apps resource descriptor and sandboxed HTML payload (`ui://milpa/<screen>`,
 * `text/html;profile=mcp-app`) conforming to MCP Apps SEP-1865.
 */
final readonly class McpAppResource
{
    public const string MIME_TYPE = 'text/html;profile=mcp-app';

    /**
     * @param string       $uri             `ui://milpa/<screen>` identifier
     * @param string       $name            human-readable resource title
     * @param string       $html            sandboxed, strictly escaped HTML payload with zero inline scripts
     * @param list<string> $connectDomains  explicitly allowed HTTPS connect origins
     * @param list<string> $resourceDomains explicitly allowed HTTPS static resource origins
     * @param bool         $prefersBorder   whether the host client should draw a frame around the app
     */
    public function __construct(
        public string $uri,
        public string $name,
        public string $html,
        public array $connectDomains = [],
        public array $resourceDomains = [],
        public bool $prefersBorder = true,
    ) {
    }

    /**
     * Returns the MCP `resources/list` entry carrying `_meta.ui` CSP metadata.
     *
     * @return array<string, mixed>
     */
    public function toResourceDefinition(): array
    {
        return [
            'uri' => $this->uri,
            'name' => $this->name,
            'mimeType' => self::MIME_TYPE,
            '_meta' => $this->uiMeta(),
        ];
    }

    /**
     * Returns the MCP `resources/read` content item carrying the sandboxed HTML payload.
     *
     * @return array<string, mixed>
     */
    public function toResourceContents(): array
    {
        return [
            'uri' => $this->uri,
            'mimeType' => self::MIME_TYPE,
            'text' => $this->html,
            '_meta' => $this->uiMeta(),
        ];
    }

    /**
     * @return array{ui: array{csp: array{connectDomains: list<string>, resourceDomains: list<string>}, prefersBorder: bool}}
     */
    private function uiMeta(): array
    {
        return [
            'ui' => [
                'csp' => [
                    'connectDomains' => $this->connectDomains,
                    'resourceDomains' => $this->resourceDomains,
                ],
                'prefersBorder' => $this->prefersBorder,
            ],
        ];
    }
}
