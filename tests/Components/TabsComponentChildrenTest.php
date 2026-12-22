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

namespace Milpa\Live\Tests\Components;

use Milpa\Live\Components\Primitives\TabsComponent;
use Milpa\Live\ValueObjects\ChildNode;
use Milpa\Live\ValueObjects\ComponentContext;
use Milpa\Live\ValueObjects\InteractionRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** Tabs keep string content and additive typed children in signed, JSON-serializable meta. */
#[CoversClass(TabsComponent::class)]
#[CoversClass(ChildNode::class)]
final class TabsComponentChildrenTest extends TestCase
{
    public function testLegacyContentOnlyTabsNormalizeSerializeAndSwitchIdentically(): void
    {
        $component = new TabsComponent();
        $state = $component->mount([
            'tabs' => [
                ['id' => 'overview', 'label' => 'Overview', 'content' => 'Summary'],
                ['id' => 'prs', 'label' => 'PRs', 'content' => '1RM history', 'badge' => '4'],
                ['id' => 'locked', 'label' => 'Billing', 'disabled' => true],
            ],
        ], new ComponentContext('tabs-legacy'));

        self::assertSame('overview', $state->data['activeTab']);
        self::assertSame(
            [
                [
                    'id' => 'overview',
                    'label' => 'Overview',
                    'content' => 'Summary',
                    'badge' => '',
                    'disabled' => false,
                    'children' => [],
                ],
                [
                    'id' => 'prs',
                    'label' => 'PRs',
                    'content' => '1RM history',
                    'badge' => '4',
                    'disabled' => false,
                    'children' => [],
                ],
                [
                    'id' => 'locked',
                    'label' => 'Billing',
                    'content' => '',
                    'badge' => '',
                    'disabled' => true,
                    'children' => [],
                ],
            ],
            $state->meta['tabs'],
        );
        self::assertSame(
            $state->meta['tabs'],
            json_decode((string) json_encode($state->meta['tabs'], \JSON_THROW_ON_ERROR), true),
        );

        $selected = $component->handle(new InteractionRequest(
            componentId: 'tabs-legacy',
            componentName: 'tabs',
            action: 'select',
            state: $state,
            payload: ['tab' => 'prs'],
        ));
        self::assertSame([], $selected->errors);
        self::assertSame('prs', $selected->state->data['activeTab']);
        self::assertSame($state->meta['tabs'], $selected->state->meta['tabs']);

        $disabled = $component->handle(new InteractionRequest(
            componentId: 'tabs-legacy',
            componentName: 'tabs',
            action: 'select',
            state: $selected->state,
            payload: ['tab' => 'locked'],
        ));
        self::assertArrayHasKey('tab', $disabled->errors);
        self::assertSame('prs', $disabled->state->data['activeTab']);
    }

    public function testDeclarativeChildrenNormalizeIntoSerializableMetaAndSurviveSelect(): void
    {
        $component = new TabsComponent();
        $children = [
            [
                'component' => 'stack',
                'props' => ['direction' => 'vertical', 'gap' => 'sm'],
                'children' => [
                    ['component' => 'badge', 'props' => ['label' => 'Live', 'tone' => 'success']],
                    ['component' => 'callout', 'props' => ['title' => 'Note', 'body' => 'Keep shipping.']],
                    ['component' => 'progress', 'props' => ['value' => 40, 'max' => 100]],
                    [
                        'component' => 'disclosure',
                        'props' => ['title' => 'Details', 'body' => 'Nested copy.'],
                        'children' => [
                            ['component' => 'text', 'props' => ['value' => 'Plain nested text.']],
                        ],
                    ],
                ],
            ],
        ];

        $state = $component->mount([
            'tabs' => [
                ['id' => 'overview', 'label' => 'Overview', 'content' => 'Summary', 'children' => $children],
                ['id' => 'history', 'label' => 'History', 'content' => 'Older'],
            ],
        ], new ComponentContext('tabs-decl'));

        $expected = ChildNode::normalizeList($children);
        self::assertSame($expected, $state->meta['tabs'][0]['children']);
        self::assertSame([], $state->meta['tabs'][1]['children']);
        self::assertSame(
            $state->meta['tabs'],
            json_decode((string) json_encode($state->meta['tabs'], \JSON_THROW_ON_ERROR), true),
        );

        $selected = $component->handle(new InteractionRequest(
            componentId: 'tabs-decl',
            componentName: 'tabs',
            action: 'select',
            state: $state,
            payload: ['tab' => 'history'],
        ));
        self::assertSame('history', $selected->state->data['activeTab']);
        self::assertSame($expected, $selected->state->meta['tabs'][0]['children']);
    }

    public function testChildNodeInstancesNormalizeTheSameWayAsDeclarativeArrays(): void
    {
        $tree = new ChildNode(
            'stack',
            ['direction' => 'horizontal'],
            [
                new ChildNode('badge', ['label' => 'New']),
                new ChildNode('progress', ['value' => 10, 'max' => 20]),
            ],
        );

        $fromInstances = (new TabsComponent())->mount([
            'tabs' => [
                ['id' => 'main', 'label' => 'Main', 'children' => [$tree]],
            ],
        ], new ComponentContext('tabs-inst'));

        $fromArrays = (new TabsComponent())->mount([
            'tabs' => [
                ['id' => 'main', 'label' => 'Main', 'children' => [$tree->toArray()]],
            ],
        ], new ComponentContext('tabs-arr'));

        self::assertSame($fromInstances->meta['tabs'][0]['children'], $fromArrays->meta['tabs'][0]['children']);
        self::assertSame([$tree->toArray()], $fromInstances->meta['tabs'][0]['children']);
    }

    public function testTabsCombiningContentAndChildrenPreserveBoth(): void
    {
        $state = (new TabsComponent())->mount([
            'tabs' => [
                [
                    'id' => 'overview',
                    'label' => 'Overview',
                    'content' => 'Fallback summary',
                    'children' => [
                        ['component' => 'badge', 'props' => ['label' => 'Updated']],
                    ],
                ],
            ],
        ], new ComponentContext('tabs-both'));

        self::assertSame('Fallback summary', $state->meta['tabs'][0]['content']);
        self::assertSame(
            [
                [
                    'component' => 'badge',
                    'props' => ['label' => 'Updated'],
                    'children' => [],
                ],
            ],
            $state->meta['tabs'][0]['children'],
        );
    }

    public function testContractDocumentsOptionalChildrenWithoutDroppingRequiredTabs(): void
    {
        $schema = TabsComponent::contract()->propsSchema['tabs'];

        self::assertSame('array', $schema['type']);
        self::assertTrue($schema['required']);
        self::assertFalse($schema['items']['properties']['children']['required']);
        self::assertSame('select', array_key_first(TabsComponent::contract()->actions));
    }

    public function testInvalidComponentNameOnTabChildrenThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/identifier/');

        (new TabsComponent())->mount([
            'tabs' => [
                [
                    'id' => 'overview',
                    'label' => 'Overview',
                    'children' => [
                        ['component' => '<script>'],
                    ],
                ],
            ],
        ], new ComponentContext('tabs-bad-name'));
    }

    public function testRawHtmlPropOnTabChildrenThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/raw HTML key/');

        (new TabsComponent())->mount([
            'tabs' => [
                [
                    'id' => 'overview',
                    'label' => 'Overview',
                    'children' => [
                        ['component' => 'stack', 'props' => ['childrenHtml' => '<b>nope</b>']],
                    ],
                ],
            ],
        ], new ComponentContext('tabs-html'));
    }

    public function testExceedingMaxDepthOnTabChildrenThrows(): void
    {
        $node = ['component' => 'stack', 'props' => [], 'children' => []];
        for ($i = 0; $i < ChildNode::MAX_DEPTH; ++$i) {
            $node = ['component' => 'stack', 'props' => [], 'children' => [$node]];
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/maximum depth/');

        (new TabsComponent())->mount([
            'tabs' => [
                ['id' => 'overview', 'label' => 'Overview', 'children' => [$node]],
            ],
        ], new ComponentContext('tabs-depth'));
    }

    public function testExceedingMaxNodesOnTabChildrenThrows(): void
    {
        $children = [];
        for ($i = 0; $i <= ChildNode::MAX_NODES; ++$i) {
            $children[] = ['component' => 'badge', 'props' => ['label' => (string) $i]];
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/maximum of 64 nodes/');

        (new TabsComponent())->mount([
            'tabs' => [
                ['id' => 'overview', 'label' => 'Overview', 'children' => $children],
            ],
        ], new ComponentContext('tabs-nodes'));
    }

    public function testObjectPropOnTabChildrenThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/JSON-serializable/');

        (new TabsComponent())->mount([
            'tabs' => [
                [
                    'id' => 'overview',
                    'label' => 'Overview',
                    'children' => [
                        ['component' => 'badge', 'props' => ['label' => new \stdClass()]],
                    ],
                ],
            ],
        ], new ComponentContext('tabs-object'));
    }

    public function testNonListChildrenOnATabThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/list/');

        (new TabsComponent())->mount([
            'tabs' => [
                ['id' => 'overview', 'label' => 'Overview', 'children' => 'not-a-list'],
            ],
        ], new ComponentContext('tabs-scalar-children'));
    }
}
