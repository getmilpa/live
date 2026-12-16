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
 * Compact semantic status or category badge primitive (`label`, `tone`, optional indicator `dot`).
 */
final class BadgeComponent extends AbstractDashboardComponent
{
    /** @var list<string> */
    private const TONES = ['neutral', 'accent', 'secondary', 'success', 'warning', 'danger', 'info'];

    /** This primitive's runtime contract (`label`, `tone`, `dot`). */
    public static function contract(): ComponentContract
    {
        return new ComponentContract(
            name: 'badge',
            contractVersion: '0.28.0',
            summary: 'Compact semantic status or category badge pill.',
            designContract: '@milpa/design:components/milpa-badge.contract.json',
            defaultTemplate: 'components/badge.latte',
            propsSchema: [
                'label' => ['type' => 'string', 'required' => true],
                'tone' => ['type' => 'string', 'default' => 'neutral', 'enum' => self::TONES],
                'dot' => ['type' => 'boolean', 'default' => false],
            ],
            stateSchema: ['ready' => ['type' => 'boolean']],
        );
    }

    protected function meta(array $props): array
    {
        $tone = (string) ($props['tone'] ?? 'neutral');

        return [
            'label' => (string) ($props['label'] ?? ''),
            'tone' => \in_array($tone, self::TONES, true) ? $tone : 'neutral',
            'dot' => $this->boolProp($props['dot'] ?? false),
        ];
    }
}
