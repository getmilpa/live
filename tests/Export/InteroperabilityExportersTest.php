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

namespace Milpa\Live\Tests\Export;

use Milpa\Live\Export\A2uiExporter;
use Milpa\Live\Export\McpAppExporter;
use Milpa\Live\Export\McpAppResource;
use Milpa\Live\ValueObjects\ChildNode;
use PHPUnit\Framework\TestCase;

final class InteroperabilityExportersTest extends TestCase
{
    public function testA2uiExporterProducesCanonicalV1StreamAndNdjson(): void
    {
        $tree = new ChildNode('stack', ['direction' => 'vertical'], [
            new ChildNode('heading', ['text' => 'Orders Dashboard']),
            new ChildNode('stack', ['direction' => 'horizontal'], [
                new ChildNode('badge', ['text' => 'Live']),
                new ChildNode('progress', ['label' => 'Sync', 'value' => 3, 'max' => 4]),
            ]),
            new ChildNode('callout', ['title' => 'Notice', 'body' => 'All systems healthy']),
            new ChildNode('panel', [], [new ChildNode('text', ['text' => 'Single child card'])]),
            new ChildNode('metric-card', [], [
                new ChildNode('text', ['text' => 'A']),
                new ChildNode('text', ['text' => 'B']),
            ]),
            new ChildNode('input', ['label' => 'Title', 'value' => 'Hello']),
            new ChildNode('textarea', ['label' => 'Notes', 'value' => 'Details']),
            new ChildNode('checkbox', ['label' => 'Published', 'checked' => true]),
            new ChildNode('select', ['value' => 'es', 'options' => [
                ['value' => 'es', 'label' => 'Spanish'],
                'en' => 'English',
            ]]),
            new ChildNode('tabs', [], [new ChildNode('text', ['text' => 'First tab'])]),
            new ChildNode('divider'),
            new ChildNode('button', ['label' => 'Publish', 'action' => 'post:publish']),
        ]);

        $messages = A2uiExporter::export('orders.main', $tree, [
            'count' => 12,
            'active' => true,
            'title' => 'Orders',
            'nested' => ['owner' => 'ops'],
        ]);

        self::assertCount(3, $messages);
        self::assertArrayHasKey('surfaceUpdate', $messages[0]);
        self::assertArrayHasKey('dataModelUpdate', $messages[1]);
        self::assertArrayHasKey('beginRendering', $messages[2]);
        self::assertSame('orders.main', $messages[2]['beginRendering']['surfaceId']);
        self::assertSame(A2uiExporter::CATALOG_ID, $messages[2]['beginRendering']['catalogId']);

        $ndjson = A2uiExporter::toJsonLines('orders.main', $tree);
        $lines = explode("\n", trim($ndjson));
        self::assertCount(2, $lines);
        foreach ($lines as $line) {
            self::assertIsArray(json_decode($line, true, 512, \JSON_THROW_ON_ERROR));
        }
    }

    public function testA2uiExporterFailsClosedOnUnknownComponentsBadSurfaceAndBadData(): void
    {
        $valid = new ChildNode('text', ['text' => 'ok']);

        $invalid = [
            static fn () => A2uiExporter::export('bad surface!', $valid),
            static fn () => A2uiExporter::export('ok', new ChildNode('custom.unknown', [])),
            static fn () => A2uiExporter::export('ok', $valid, ['' => 'x']),
            static fn () => A2uiExporter::export('ok', $valid, ['bad' => new \stdClass()]),
        ];

        foreach ($invalid as $index => $call) {
            try {
                $call();
                self::fail('Expected InvalidArgumentException for A2UI case #' . $index);
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testMcpAppExporterEmitsStrictSandboxedResourceAndRejectsUnsafeOrigins(): void
    {
        $tree = new ChildNode('stack', ['direction' => 'vertical'], [
            new ChildNode('heading', ['text' => 'Summary <script>alert(1)</script>']),
            new ChildNode('badge', ['text' => 'v1']),
            new ChildNode('text', ['text' => 'Hello world']),
            new ChildNode('callout', ['title' => 'Ready']),
            new ChildNode('panel', [], [new ChildNode('text', ['text' => 'Inside panel'])]),
            new ChildNode('button', ['label' => 'Run', 'action' => 'ops:check']),
            new ChildNode('divider'),
            new ChildNode('input', ['label' => 'Search']),
        ]);

        $resource = McpAppExporter::export(
            screenId: 'ops.summary',
            title: 'Ops Summary',
            root: $tree,
            connectDomains: ['https://api.example.org/'],
            resourceDomains: ['https://cdn.example.org'],
        );

        self::assertSame('ui://milpa/ops.summary', $resource->uri);
        self::assertSame(McpAppResource::MIME_TYPE, $resource->toResourceDefinition()['mimeType']);
        self::assertSame(['https://api.example.org'], $resource->toResourceDefinition()['_meta']['ui']['csp']['connectDomains']);
        self::assertSame(['https://cdn.example.org'], $resource->toResourceContents()['_meta']['ui']['csp']['resourceDomains']);
        self::assertStringContainsString("script-src 'none'", $resource->html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $resource->html);
        self::assertStringNotContainsString('<script>', $resource->html);
        self::assertStringNotContainsString('milpa-live-boot', $resource->html);

        $invalid = [
            static fn () => McpAppExporter::export('Bad_Screen!', 'Title', $tree),
            static fn () => McpAppExporter::export('ok', '', $tree),
            static fn () => McpAppExporter::export('ok', "Title\n", $tree),
            static fn () => McpAppExporter::export('ok', 'Title', $tree, connectDomains: ['http://insecure.example.org']),
            static fn () => McpAppExporter::export('ok', 'Title', $tree, connectDomains: ['https://*.example.org']),
            static fn () => McpAppExporter::export('ok', 'Title', $tree, resourceDomains: ["https://cdn.example.org; script-src *"]),
        ];

        foreach ($invalid as $index => $call) {
            try {
                $call();
                self::fail('Expected InvalidArgumentException for MCP App case #' . $index);
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
