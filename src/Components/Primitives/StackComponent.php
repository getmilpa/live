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

namespace Milpa\Live\Components\Primitives;

use Milpa\Live\Components\Dashboard\AbstractDashboardComponent;
use Milpa\Live\ValueObjects\ComponentContract;

/**
 * Composable vertical or horizontal flex layout container primitive — carries direction, gap,
 * alignment, justification, wrapping, dividers, and optional child markup without declaring actions.
 */
final class StackComponent extends AbstractDashboardComponent
{
    /** @var list<string> */
    private const DIRECTIONS = ['vertical', 'horizontal'];

    /** @var list<string> */
    private const GAPS = ['none', 'xs', 'sm', 'md', 'lg', 'xl'];

    /** @var list<string> */
    private const ALIGNS = ['start', 'center', 'end', 'stretch', 'baseline'];

    /** @var list<string> */
    private const JUSTIFIES = ['start', 'center', 'end', 'between', 'around', 'evenly'];

    /** This primitive's runtime contract (`direction`, `gap`, `align`, `justify`, `wrap`, `dividers`). */
    public static function contract(): ComponentContract
    {
        return new ComponentContract(
            name: 'stack',
            contractVersion: '0.29.0',
            summary: 'Composable vertical or horizontal layout stack container.',
            designContract: '@milpa/design:layouts/milpa-stack.contract.json',
            defaultTemplate: 'components/stack.latte',
            propsSchema: [
                'direction' => ['type' => 'string', 'default' => 'vertical', 'enum' => self::DIRECTIONS],
                'gap' => ['type' => 'string', 'default' => 'md', 'enum' => self::GAPS],
                'align' => ['type' => 'string', 'default' => 'stretch', 'enum' => self::ALIGNS],
                'justify' => ['type' => 'string', 'default' => 'start', 'enum' => self::JUSTIFIES],
                'wrap' => ['type' => 'boolean', 'default' => false],
                'dividers' => ['type' => 'boolean', 'default' => false],
                'childrenHtml' => ['type' => 'string', 'required' => false],
            ],
            stateSchema: ['ready' => ['type' => 'boolean']],
        );
    }

    protected function meta(array $props): array
    {
        $direction = (string) ($props['direction'] ?? 'vertical');
        $gap = (string) ($props['gap'] ?? 'md');
        $align = (string) ($props['align'] ?? 'stretch');
        $justify = (string) ($props['justify'] ?? 'start');

        return [
            'direction' => \in_array($direction, self::DIRECTIONS, true) ? $direction : 'vertical',
            'gap' => \in_array($gap, self::GAPS, true) ? $gap : 'md',
            'align' => \in_array($align, self::ALIGNS, true) ? $align : 'stretch',
            'justify' => \in_array($justify, self::JUSTIFIES, true) ? $justify : 'start',
            'wrap' => $this->boolProp($props['wrap'] ?? false),
            'dividers' => $this->boolProp($props['dividers'] ?? false),
        ];
    }
}
