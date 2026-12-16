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
 * Non-Turing-complete, statically bounded boolean predicate evaluator for dynamic UI visibility
 * and conditional bindings (`visibleWhen`).
 *
 * Predicates are JSON-serializable single-operator trees with hard structural bounds
 * ({@see MAX_DEPTH}, {@see MAX_NODES}, {@see MAX_LIST_ITEMS}), zero regexes, zero loops, and zero
 * dynamic evaluation. Every expression is validated completely before evaluation so malformed
 * predicates fail loudly at define-time as well as render-time.
 */
final class BoundedPredicate
{
    public const MAX_DEPTH = 6;
    public const MAX_NODES = 32;
    public const MAX_LIST_ITEMS = 64;
    private const MAX_PATH_SEGMENTS = 6;
    private const MAX_COMBINATOR_ARGS = 16;

    /** @var list<string> */
    private const COMPARISON_OPS = ['eq', 'neq', 'lt', 'lte', 'gt', 'gte'];

    /** @var list<string> */
    private const FORBIDDEN_SEGMENTS = ['__proto__', 'constructor', 'prototype'];

    /**
     * Validates a declarative predicate AST against the closed grammar and safety bounds.
     *
     * @param array<string, mixed> $expression
     *
     * @throws InvalidPredicateException When the expression uses unknown operators, invalid arity,
     *                                   forbidden path segments, or exceeds depth/node budgets.
     */
    public static function validate(array $expression): void
    {
        $nodes = 0;
        self::validatePredicateNode($expression, 1, $nodes);
    }

    /**
     * Validates and evaluates a predicate against a read-only data map and granted principal scopes.
     *
     * @param array<string, mixed> $expression
     * @param array<string, mixed> $data
     * @param list<string>         $scopes
     *
     * @throws InvalidPredicateException When the predicate is structurally invalid.
     */
    public static function evaluate(array $expression, array $data = [], array $scopes = []): bool
    {
        self::validate($expression);

        return self::evalPredicate($expression, $data, $scopes);
    }

    /**
     * @param array<mixed, mixed> $node
     */
    private static function validatePredicateNode(array $node, int $depth, int &$nodes): void
    {
        self::consumeNode($depth, $nodes);

        if (\count($node) !== 1) {
            throw new InvalidPredicateException('A predicate object must declare exactly one operator key.');
        }

        $operator = array_key_first($node);
        if (!\is_string($operator)) {
            throw new InvalidPredicateException('Predicate operator must be a string.');
        }

        $arg = $node[$operator];

        if (\in_array($operator, self::COMPARISON_OPS, true)) {
            if (!\is_array($arg) || !array_is_list($arg) || \count($arg) !== 2) {
                throw new InvalidPredicateException(sprintf('Operator "%s" requires a two-element list [left, right].', $operator));
            }
            self::validateValueOperand($arg[0], $depth + 1, $nodes);
            self::validateValueOperand($arg[1], $depth + 1, $nodes);

            return;
        }

        if ($operator === 'and' || $operator === 'or') {
            if (!\is_array($arg) || !array_is_list($arg) || $arg === []) {
                throw new InvalidPredicateException(sprintf('Operator "%s" requires a non-empty list of predicates.', $operator));
            }
            if (\count($arg) > self::MAX_COMBINATOR_ARGS) {
                throw new InvalidPredicateException(sprintf('Operator "%s" accepts at most %d sub-predicates.', $operator, self::MAX_COMBINATOR_ARGS));
            }
            foreach ($arg as $child) {
                if (!\is_array($child)) {
                    throw new InvalidPredicateException(sprintf('Every child of "%s" must be a predicate object.', $operator));
                }
                self::validatePredicateNode($child, $depth + 1, $nodes);
            }

            return;
        }

        if ($operator === 'not') {
            $inner = \is_array($arg) && array_is_list($arg) && \count($arg) === 1 ? $arg[0] : $arg;
            if (!\is_array($inner) || array_is_list($inner)) {
                throw new InvalidPredicateException('Operator "not" requires a single predicate object.');
            }
            self::validatePredicateNode($inner, $depth + 1, $nodes);

            return;
        }

        if ($operator === 'in') {
            if (!\is_array($arg) || !array_is_list($arg) || \count($arg) !== 2) {
                throw new InvalidPredicateException('Operator "in" requires a two-element list [needle, haystack].');
            }
            self::validateValueOperand($arg[0], $depth + 1, $nodes);
            self::validateHaystackOperand($arg[1], $depth + 1, $nodes);

            return;
        }

        if ($operator === 'isEmpty') {
            $operand = \is_array($arg) && array_is_list($arg) && \count($arg) === 1 ? $arg[0] : $arg;
            self::validateValueOperand($operand, $depth + 1, $nodes);

            return;
        }

        if ($operator === 'hasScope') {
            $scope = \is_array($arg) && array_is_list($arg) && \count($arg) === 1 ? $arg[0] : $arg;
            if (!\is_string($scope) || trim($scope) === '') {
                throw new InvalidPredicateException('Operator "hasScope" requires a non-empty scope string.');
            }

            return;
        }

        throw new InvalidPredicateException(sprintf('Unknown predicate operator "%s".', $operator));
    }

    private static function validateValueOperand(mixed $operand, int $depth, int &$nodes): void
    {
        self::consumeNode($depth, $nodes);

        if ($operand === null || \is_scalar($operand)) {
            return;
        }

        if (\is_array($operand) && \count($operand) === 1 && \array_key_exists('var', $operand)) {
            self::validateVarPath($operand['var']);

            return;
        }

        throw new InvalidPredicateException('Value operands must be scalar, null, or a {"var": "path"} reference.');
    }

    private static function validateHaystackOperand(mixed $operand, int $depth, int &$nodes): void
    {
        self::consumeNode($depth, $nodes);

        if (\is_array($operand) && \count($operand) === 1 && \array_key_exists('var', $operand)) {
            self::validateVarPath($operand['var']);

            return;
        }

        if (!\is_array($operand) || !array_is_list($operand)) {
            throw new InvalidPredicateException('The second operand of "in" must be a literal list or {"var": "path"}.');
        }

        if (\count($operand) > self::MAX_LIST_ITEMS) {
            throw new InvalidPredicateException(sprintf('Literal list in "in" exceeds maximum of %d items.', self::MAX_LIST_ITEMS));
        }

        foreach ($operand as $item) {
            if ($item !== null && !\is_scalar($item)) {
                throw new InvalidPredicateException('Literal list items in "in" must be scalar or null.');
            }
        }
    }

    private static function validateVarPath(mixed $path): void
    {
        if (!\is_string($path) || trim($path) === '') {
            throw new InvalidPredicateException('A {"var": "..."} reference requires a non-empty string path.');
        }

        $segments = explode('.', $path);
        if (\count($segments) > self::MAX_PATH_SEGMENTS) {
            throw new InvalidPredicateException(sprintf('Variable path "%s" exceeds maximum depth of %d segments.', $path, self::MAX_PATH_SEGMENTS));
        }

        foreach ($segments as $segment) {
            if ($segment === '' || \in_array($segment, self::FORBIDDEN_SEGMENTS, true) || !preg_match('/^[A-Za-z0-9_-]+$/', $segment)) {
                throw new InvalidPredicateException(sprintf('Invalid variable path segment "%s" in "%s".', $segment, $path));
            }
        }
    }

    private static function consumeNode(int $depth, int &$nodes): void
    {
        if ($depth > self::MAX_DEPTH) {
            throw new InvalidPredicateException(sprintf('Predicate exceeds maximum nesting depth of %d.', self::MAX_DEPTH));
        }

        $nodes++;
        if ($nodes > self::MAX_NODES) {
            throw new InvalidPredicateException(sprintf('Predicate exceeds maximum node budget of %d.', self::MAX_NODES));
        }
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, mixed> $data
     * @param list<string>         $scopes
     */
    private static function evalPredicate(array $node, array $data, array $scopes): bool
    {
        $operator = (string) array_key_first($node);
        $arg = $node[$operator];

        return match ($operator) {
            'eq' => self::isEqual(self::resolveValue($arg[0], $data), self::resolveValue($arg[1], $data)),
            'neq' => !self::isEqual(self::resolveValue($arg[0], $data), self::resolveValue($arg[1], $data)),
            'lt' => ($cmp = self::compareOrdered($arg[0], $arg[1], $data)) !== null && $cmp < 0,
            'lte' => ($cmp = self::compareOrdered($arg[0], $arg[1], $data)) !== null && $cmp <= 0,
            'gt' => ($cmp = self::compareOrdered($arg[0], $arg[1], $data)) !== null && $cmp > 0,
            'gte' => ($cmp = self::compareOrdered($arg[0], $arg[1], $data)) !== null && $cmp >= 0,
            'and' => self::evalAnd($arg, $data, $scopes),
            'or' => self::evalOr($arg, $data, $scopes),
            'not' => !self::evalPredicate(
                \is_array($arg) && array_is_list($arg) && \count($arg) === 1 ? $arg[0] : $arg,
                $data,
                $scopes,
            ),
            'in' => self::evalIn($arg[0], $arg[1], $data),
            'isEmpty' => self::evalIsEmpty(
                \is_array($arg) && array_is_list($arg) && \count($arg) === 1 ? $arg[0] : $arg,
                $data,
            ),
            'hasScope' => self::evalHasScope(
                \is_array($arg) && array_is_list($arg) && \count($arg) === 1 ? (string) $arg[0] : (string) $arg,
                $scopes,
            ),
            default => false,
        };
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function resolveValue(mixed $operand, array $data): mixed
    {
        if (\is_array($operand) && \count($operand) === 1 && \array_key_exists('var', $operand)) {
            $cursor = $data;
            foreach (explode('.', (string) $operand['var']) as $segment) {
                if (!\is_array($cursor) || !\array_key_exists($segment, $cursor)) {
                    return null;
                }
                $cursor = $cursor[$segment];
            }

            return $cursor;
        }

        return $operand;
    }

    private static function isEqual(mixed $left, mixed $right): bool
    {
        if ((\is_int($left) || \is_float($left)) && (\is_int($right) || \is_float($right))) {
            return (float) $left === (float) $right;
        }

        return $left === $right;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function compareOrdered(mixed $leftOperand, mixed $rightOperand, array $data): ?int
    {
        $left = self::resolveValue($leftOperand, $data);
        $right = self::resolveValue($rightOperand, $data);

        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left <=> (float) $right;
        }

        if (\is_string($left) && \is_string($right)) {
            return strcmp($left, $right);
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $children
     * @param array<string, mixed>       $data
     * @param list<string>               $scopes
     */
    private static function evalAnd(array $children, array $data, array $scopes): bool
    {
        foreach ($children as $child) {
            if (!self::evalPredicate($child, $data, $scopes)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<array<string, mixed>> $children
     * @param array<string, mixed>       $data
     * @param list<string>               $scopes
     */
    private static function evalOr(array $children, array $data, array $scopes): bool
    {
        foreach ($children as $child) {
            if (self::evalPredicate($child, $data, $scopes)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function evalIn(mixed $needleOperand, mixed $haystackOperand, array $data): bool
    {
        $needle = self::resolveValue($needleOperand, $data);
        $haystack = self::resolveValue($haystackOperand, $data);
        if (!\is_array($haystack)) {
            return false;
        }

        foreach ($haystack as $item) {
            if (self::isEqual($needle, $item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function evalIsEmpty(mixed $operand, array $data): bool
    {
        $value = self::resolveValue($operand, $data);
        if ($value === null || $value === '' || $value === []) {
            return true;
        }

        return \is_string($value) && trim($value) === '';
    }

    /**
     * @param list<string> $scopes
     */
    private static function evalHasScope(string $required, array $scopes): bool
    {
        foreach ($scopes as $granted) {
            if ($granted === $required || $granted === '*') {
                return true;
            }
            if (str_ends_with($granted, ':*')) {
                $prefix = substr($granted, 0, -1);
                if (str_starts_with($required, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }
}
