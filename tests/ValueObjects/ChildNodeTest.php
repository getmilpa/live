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

namespace Milpa\Live\Tests\ValueObjects;

use Milpa\Live\ValueObjects\ChildNode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** Typed child nodes stay JSON-serializable and fail closed on unsafe trees. */
#[CoversClass(ChildNode::class)]
final class ChildNodeTest extends TestCase
{
    public function testFromArrayBuildsANestedSerializableTree(): void
    {
        $node = ChildNode::fromArray([
            'component' => 'stack',
            'props' => ['direction' => 'vertical', 'gap' => 'md'],
            'children' => [
                [
                    'component' => 'badge',
                    'props' => ['label' => 'Live', 'tone' => 'success'],
                ],
                [
                    'component' => 'callout',
                    'props' => ['title' => 'Note', 'body' => 'Plain text only.'],
                ],
            ],
        ]);

        self::assertSame('stack', $node->component);
        self::assertSame(['direction' => 'vertical', 'gap' => 'md'], $node->props);
        self::assertCount(2, $node->children);
        self::assertSame('badge', $node->children[0]->component);
        self::assertSame(
            [
                'component' => 'stack',
                'props' => ['direction' => 'vertical', 'gap' => 'md'],
                'children' => [
                    [
                        'component' => 'badge',
                        'props' => ['label' => 'Live', 'tone' => 'success'],
                        'children' => [],
                    ],
                    [
                        'component' => 'callout',
                        'props' => ['title' => 'Note', 'body' => 'Plain text only.'],
                        'children' => [],
                    ],
                ],
            ],
            $node->toArray(),
        );
        self::assertSame($node->toArray(), json_decode((string) json_encode($node->toArray(), \JSON_THROW_ON_ERROR), true));
    }

    public function testNormalizeListAcceptsInstancesAndDeclarativeArrays(): void
    {
        $badge = new ChildNode('badge', ['label' => 'Ready']);
        $normalized = ChildNode::normalizeList([
            $badge,
            [
                'component' => 'progress',
                'props' => ['value' => 40, 'max' => 100, 'indeterminate' => false],
                'children' => [],
            ],
        ]);

        self::assertSame(
            [
                [
                    'component' => 'badge',
                    'props' => ['label' => 'Ready'],
                    'children' => [],
                ],
                [
                    'component' => 'progress',
                    'props' => ['value' => 40, 'max' => 100, 'indeterminate' => false],
                    'children' => [],
                ],
            ],
            $normalized,
        );
        self::assertSame([], ChildNode::normalizeList(null));
        self::assertSame([], ChildNode::normalizeList([]));
    }

    public function testTrimmedComponentIdentifiersAreAccepted(): void
    {
        $node = ChildNode::fromArray(['component' => '  stack  ']);

        self::assertSame('stack', $node->component);
        self::assertSame([], $node->props);
        self::assertSame([], $node->children);
    }

    public function testNestedPlainPropsArePreserved(): void
    {
        $node = ChildNode::fromArray([
            'component' => 'stack',
            'props' => [
                'meta' => ['tone' => 'info', 'flags' => [true, null, 2]],
                'count' => 3,
                'ratio' => 1.5,
            ],
        ]);

        self::assertSame(
            [
                'meta' => ['tone' => 'info', 'flags' => [true, null, 2]],
                'count' => 3,
                'ratio' => 1.5,
            ],
            $node->props,
        );
    }

    public function testExceedingMaxDepthThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/maximum depth/');

        ChildNode::fromArray($this->nestedStack(ChildNode::MAX_DEPTH + 1));
    }

    public function testTreeAtMaxDepthIsAccepted(): void
    {
        $node = ChildNode::fromArray($this->nestedStack(ChildNode::MAX_DEPTH));

        self::assertSame('stack', $node->component);
        $cursor = $node;
        for ($i = 1; $i < ChildNode::MAX_DEPTH; ++$i) {
            self::assertCount(1, $cursor->children);
            $cursor = $cursor->children[0];
        }
        self::assertSame([], $cursor->children);
    }

    public function testExceedingMaxNodesThrows(): void
    {
        $children = [];
        for ($i = 0; $i <= ChildNode::MAX_NODES; ++$i) {
            $children[] = ['component' => 'badge', 'props' => ['label' => (string) $i]];
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/maximum of 64 nodes/');

        ChildNode::normalizeList($children);
    }

    public function testMaxNodesBudgetIsAccepted(): void
    {
        $children = [];
        for ($i = 0; $i < ChildNode::MAX_NODES; ++$i) {
            $children[] = ['component' => 'badge', 'props' => ['label' => (string) $i]];
        }

        self::assertCount(ChildNode::MAX_NODES, ChildNode::normalizeList($children));
    }

    public function testEmptyComponentNameThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/identifier/');

        ChildNode::fromArray(['component' => '']);
    }

    public function testScriptComponentNameThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/identifier/');

        ChildNode::fromArray(['component' => '<script>']);
    }

    public function testPathLikeComponentNameThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/identifier/');

        ChildNode::fromArray(['component' => '../evil']);
    }

    public function testChildrenHtmlPropKeyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/raw HTML key "childrenHtml"/');

        ChildNode::fromArray([
            'component' => 'stack',
            'props' => ['childrenHtml' => '<b>nope</b>'],
        ]);
    }

    public function testRawHtmlPropKeyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/raw HTML key "rawHtml"/');

        ChildNode::fromArray([
            'component' => 'callout',
            'props' => ['rawHtml' => '<em>nope</em>'],
        ]);
    }

    public function testNestedRawHtmlPropKeyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/raw HTML key/');

        ChildNode::fromArray([
            'component' => 'stack',
            'props' => ['meta' => ['childrenHtml' => '<p>nope</p>']],
        ]);
    }

    public function testObjectPropValueThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/JSON-serializable/');

        ChildNode::fromArray([
            'component' => 'badge',
            'props' => ['label' => new \stdClass()],
        ]);
    }

    public function testClosurePropValueThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/JSON-serializable/');

        ChildNode::fromArray([
            'component' => 'badge',
            'props' => ['label' => static fn (): string => 'nope'],
        ]);
    }

    public function testResourcePropValueThrows(): void
    {
        $resource = fopen('php://memory', 'r');
        self::assertNotFalse($resource);

        try {
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessageMatches('/JSON-serializable/');

            ChildNode::fromArray([
                'component' => 'badge',
                'props' => ['handle' => $resource],
            ]);
        } finally {
            fclose($resource);
        }
    }

    public function testNonFiniteFloatPropThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/JSON-serializable/');

        ChildNode::fromArray([
            'component' => 'progress',
            'props' => ['value' => \INF],
        ]);
    }

    public function testNonListChildrenInputThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/list/');

        ChildNode::normalizeList(['component' => 'badge']);
    }

    public function testScalarChildEntryThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/declarative array or ChildNode/');

        ChildNode::normalizeList(['badge']);
    }

    public function testMissingComponentThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/component must be a non-empty identifier/');

        ChildNode::fromArray(['props' => []]);
    }

    public function testNonArrayPropsThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/props must be a plain array/');

        ChildNode::fromArray(['component' => 'badge', 'props' => 'label']);
    }

    public function testNonListNestedChildrenThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/children must be a list/');

        ChildNode::fromArray([
            'component' => 'stack',
            'children' => ['badge' => ['component' => 'badge']],
        ]);
    }

    public function testConstructorRejectsNonChildNodeChildren(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/ChildNode instances/');

        /** @phpstan-ignore-next-line intentional invalid children for the fail-closed constructor */
        new ChildNode('stack', [], [['component' => 'badge']]);
    }

    public function testConstructorRejectsAssociativeChildren(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/children must be a list/');

        new ChildNode('stack', [], ['first' => new ChildNode('badge')]);
    }

    public function testEmptyPropKeyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/non-empty string keys/');

        ChildNode::fromArray([
            'component' => 'badge',
            'props' => ['' => 'x'],
        ]);
    }

    public function testIntegerPropKeyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/non-empty string keys/');

        ChildNode::fromArray([
            'component' => 'badge',
            'props' => [0 => 'x'],
        ]);
    }

    /**
     * Builds a stack nested `$levels` deep, counting the root as level 1.
     *
     * @return array{component: string, props: array<string, mixed>, children: list<mixed>}
     */
    private function nestedStack(int $levels): array
    {
        $node = ['component' => 'stack', 'props' => [], 'children' => []];
        for ($i = 1; $i < $levels; ++$i) {
            $node = ['component' => 'stack', 'props' => [], 'children' => [$node]];
        }

        return $node;
    }
}
