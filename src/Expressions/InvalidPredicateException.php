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
 * Thrown when a declarative visibility or conditional predicate violates the closed operator
 * grammar or structural safety budgets enforced by {@see BoundedPredicate}.
 */
final class InvalidPredicateException extends \InvalidArgumentException
{
}
