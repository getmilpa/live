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
 * Semantic inline callout / notice banner primitive (`title`, `body`, `tone`, `urgency`).
 */
final class CalloutComponent extends AbstractDashboardComponent
{
    /** @var list<string> */
    private const TONES = ['note', 'tip', 'info', 'success', 'warning', 'danger'];

    /** @var list<string> */
    private const URGENCIES = ['polite', 'assertive'];

    /** This primitive's runtime contract (`title`, `body`, `tone`, `urgency`). */
    public static function contract(): ComponentContract
    {
        return new ComponentContract(
            name: 'callout',
            contractVersion: '0.28.0',
            summary: 'Semantic notice or feedback callout banner.',
            designContract: '@milpa/design:components/milpa-callout.contract.json',
            defaultTemplate: 'components/callout.latte',
            propsSchema: [
                'title' => ['type' => 'string', 'required' => true],
                'body' => ['type' => 'string', 'required' => false],
                'tone' => ['type' => 'string', 'default' => 'note', 'enum' => self::TONES],
                'urgency' => ['type' => 'string', 'required' => false, 'enum' => self::URGENCIES],
            ],
            stateSchema: ['ready' => ['type' => 'boolean']],
        );
    }

    protected function meta(array $props): array
    {
        $tone = (string) ($props['tone'] ?? 'note');
        $normalizedTone = \in_array($tone, self::TONES, true) ? $tone : 'note';

        $defaultUrgency = $normalizedTone === 'danger' ? 'assertive' : 'polite';
        $urgency = isset($props['urgency']) && \is_string($props['urgency']) ? $props['urgency'] : $defaultUrgency;

        return [
            'body' => (string) ($props['body'] ?? ''),
            'tone' => $normalizedTone,
            'urgency' => \in_array($urgency, self::URGENCIES, true) ? $urgency : $defaultUrgency,
        ];
    }
}
