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

namespace Milpa\Live\Formatting;

/**
 * Closed vocabulary of built-in pure value formatters available to dynamic UI bindings.
 *
 * Component words and screens name a formatter by ID instead of embedding arbitrary template
 * expressions or PHP callbacks, keeping formatting deterministic, portable across surfaces, and
 * free of code execution.
 */
enum FormatterId: string
{
    case Currency = 'currency';
    case Number = 'number';
    case Percent = 'percent';
    case Date = 'date';
    case Datetime = 'datetime';
    case Truncate = 'truncate';
    case BadgeMap = 'badgeMap';
    case Fallback = 'fallback';
    case Plural = 'plural';
    case Mask = 'mask';
    case Upper = 'upper';
    case Lower = 'lower';

    /**
     * Returns every declared formatter identifier in declaration order.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases(),
        );
    }
}
