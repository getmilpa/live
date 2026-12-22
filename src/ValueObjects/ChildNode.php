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

namespace Milpa\Live\ValueObjects;

/**
 * One immutable, render-target-agnostic declarative child node.
 *
 * A node names a component identifier and carries JSON-serializable props plus nested
 * {@see ChildNode} children. Render targets such as HTML or TUI walk this tree and apply
 * their own escaping; the node itself never stores raw HTML. Trees are fail-closed:
 * invalid identifiers, non-serializable props, forbidden HTML prop keys, and trees that
 * exceed {@see MAX_DEPTH} or {@see MAX_NODES} are refused with {@see \InvalidArgumentException}.
 */
final readonly class ChildNode
{
    /** Maximum nesting depth of a child tree. Root nodes in a list sit at depth 0. */
    public const int MAX_DEPTH = 4;

    /** Maximum number of nodes allowed in one child tree or sibling list. */
    public const int MAX_NODES = 64;

    /** Component identifiers are lowercase, start with a letter, and stay within 64 characters. */
    private const COMPONENT_PATTERN = '/^[a-z][a-z0-9._-]{0,63}$/';

    /**
     * Prop keys that would smuggle raw HTML into signed state.
     *
     * @var list<string>
     */
    private const FORBIDDEN_PROP_KEYS = ['childrenhtml', 'rawhtml', 'innerhtml', 'outerhtml', 'html'];

    /** Component identifier this node instantiates (for example `stack`, `badge`, or `callout`). */
    public string $component;

    /**
     * JSON-serializable plain props for this node.
     *
     * @var array<string, scalar|array<array-key, mixed>|null>
     */
    public array $props;

    /**
     * Nested child nodes, in declaration order.
     *
     * @var list<self>
     */
    public array $children;

    /**
     * @param array<string, mixed> $props    Plain JSON-serializable props; objects, resources, and closures are refused.
     * @param list<self>           $children Nested child nodes.
     */
    public function __construct(string $component, array $props = [], array $children = [])
    {
        $this->component = self::normalizeComponent($component);
        $this->props = self::normalizeProps($props);
        $this->children = self::normalizeChildInstances($children);
        self::assertTreeBounds($this);
    }

    /**
     * Parses one declarative child node, enforcing identifier, props, depth, and node-count bounds.
     *
     * `$depth` is zero-based: the root nodes of a sibling list are depth 0. `$remainingNodes`
     * is the shared node budget for the tree; pass `null` to start a fresh budget of {@see MAX_NODES}.
     *
     * @param array<string, mixed> $raw            Declarative node with `component`, optional `props`, and optional `children`.
     * @param int                  $depth          Zero-based nesting depth of this node.
     * @param int|null             $remainingNodes Shared remaining node budget, decremented as nodes are accepted.
     *
     * @param-out int $remainingNodes
     */
    public static function fromArray(array $raw, int $depth = 0, ?int &$remainingNodes = null): self
    {
        if ($depth >= self::MAX_DEPTH) {
            throw new \InvalidArgumentException(sprintf(
                'Child node tree exceeds the maximum depth of %d.',
                self::MAX_DEPTH,
            ));
        }

        $budget = $remainingNodes ?? self::MAX_NODES;
        if ($budget < 1) {
            throw new \InvalidArgumentException(sprintf(
                'Child node tree exceeds the maximum of %d nodes.',
                self::MAX_NODES,
            ));
        }
        --$budget;
        $remainingNodes = $budget;

        $component = $raw['component'] ?? null;
        if (!\is_string($component)) {
            throw new \InvalidArgumentException('Child node component must be a non-empty identifier.');
        }

        $props = $raw['props'] ?? [];
        if (!\is_array($props)) {
            throw new \InvalidArgumentException('Child node props must be a plain array.');
        }

        $childrenRaw = $raw['children'] ?? [];
        if (!\is_array($childrenRaw) || !\array_is_list($childrenRaw)) {
            throw new \InvalidArgumentException('Child node children must be a list.');
        }

        $children = [];
        foreach ($childrenRaw as $child) {
            $children[] = self::coerceNode($child, $depth + 1, $budget);
        }
        $remainingNodes = $budget;

        return new self($component, $props, $children);
    }

    /**
     * Normalizes a mixed children list into deterministic JSON-serializable arrays.
     *
     * Callers may pass {@see ChildNode} instances or raw declarative arrays. The returned
     * list is safe to store in {@see StateSnapshot::$meta}.
     *
     * @return list<array{component: string, props: array<string, mixed>, children: list<mixed>}>
     */
    public static function normalizeList(mixed $raw): array
    {
        if ($raw === null) {
            return [];
        }
        if (!\is_array($raw) || !\array_is_list($raw)) {
            throw new \InvalidArgumentException('Child nodes must be provided as a list.');
        }

        $remainingNodes = self::MAX_NODES;
        $normalized = [];
        foreach ($raw as $item) {
            $normalized[] = self::coerceNode($item, 0, $remainingNodes)->toArray();
        }

        return $normalized;
    }

    /**
     * Serializes this node into a deterministic JSON-serializable array.
     *
     * @return array{component: string, props: array<string, mixed>, children: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        $children = [];
        foreach ($this->children as $child) {
            $children[] = $child->toArray();
        }

        return [
            'component' => $this->component,
            'props' => $this->props,
            'children' => $children,
        ];
    }

    /**
     * @param int $remainingNodes Shared remaining node budget.
     */
    private static function coerceNode(mixed $raw, int $depth, int &$remainingNodes): self
    {
        if ($raw instanceof self) {
            $raw = $raw->toArray();
        }
        if (!\is_array($raw)) {
            throw new \InvalidArgumentException('Each child node must be a declarative array or ChildNode instance.');
        }

        return self::fromArray($raw, $depth, $remainingNodes);
    }

    private static function normalizeComponent(string $component): string
    {
        $trimmed = trim($component);
        if ($trimmed === '' || preg_match(self::COMPONENT_PATTERN, $trimmed) !== 1) {
            throw new \InvalidArgumentException(
                'Child node component must be a non-empty identifier matching the allowed pattern.',
            );
        }

        return $trimmed;
    }

    /**
     * @param array<mixed> $props
     *
     * @return array<string, scalar|array<array-key, mixed>|null>
     */
    private static function normalizeProps(array $props): array
    {
        $normalized = [];
        foreach ($props as $key => $value) {
            if (!\is_string($key) || $key === '') {
                throw new \InvalidArgumentException('Child node props must use non-empty string keys.');
            }
            if (\in_array(strtolower($key), self::FORBIDDEN_PROP_KEYS, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'Child node props cannot include the raw HTML key "%s".',
                    $key,
                ));
            }
            $normalized[$key] = self::normalizePlainValue($value);
        }

        return $normalized;
    }

    /**
     * @return scalar|array<array-key, mixed>|null
     */
    private static function normalizePlainValue(mixed $value): mixed
    {
        if ($value === null || \is_scalar($value)) {
            if (\is_float($value) && !\is_finite($value)) {
                throw new \InvalidArgumentException('Child node props must be JSON-serializable plain data.');
            }

            return $value;
        }

        if (!\is_array($value)) {
            throw new \InvalidArgumentException('Child node props must be JSON-serializable plain data.');
        }

        $normalized = [];
        foreach ($value as $key => $nested) {
            if (\is_string($key) && \in_array(strtolower($key), self::FORBIDDEN_PROP_KEYS, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'Child node props cannot include the raw HTML key "%s".',
                    $key,
                ));
            }
            $normalized[$key] = self::normalizePlainValue($nested);
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $children
     *
     * @return list<self>
     */
    private static function normalizeChildInstances(array $children): array
    {
        if (!\array_is_list($children)) {
            throw new \InvalidArgumentException('Child node children must be a list.');
        }

        $normalized = [];
        foreach ($children as $child) {
            if (!$child instanceof self) {
                throw new \InvalidArgumentException('Child node children must be ChildNode instances.');
            }
            $normalized[] = $child;
        }

        return $normalized;
    }

    private static function assertTreeBounds(self $node): void
    {
        $remainingNodes = self::MAX_NODES;
        self::walkTreeBounds($node, 0, $remainingNodes);
    }

    /**
     * @param int $remainingNodes Remaining node budget for this tree.
     */
    private static function walkTreeBounds(self $node, int $depth, int &$remainingNodes): void
    {
        if ($depth >= self::MAX_DEPTH) {
            throw new \InvalidArgumentException(sprintf(
                'Child node tree exceeds the maximum depth of %d.',
                self::MAX_DEPTH,
            ));
        }
        if ($remainingNodes < 1) {
            throw new \InvalidArgumentException(sprintf(
                'Child node tree exceeds the maximum of %d nodes.',
                self::MAX_NODES,
            ));
        }
        --$remainingNodes;

        foreach ($node->children as $child) {
            self::walkTreeBounds($child, $depth + 1, $remainingNodes);
        }
    }
}
