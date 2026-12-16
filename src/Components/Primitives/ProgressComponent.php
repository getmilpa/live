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
use Milpa\Live\Events\LiveEventEmitter;
use Milpa\Live\ValueObjects\ActionContract;
use Milpa\Live\ValueObjects\ComponentContract;
use Milpa\Live\ValueObjects\InteractionRequest;
use Milpa\Live\ValueObjects\InteractionResult;
use Milpa\Live\ValueObjects\StateSnapshot;

/**
 * Determinate or indeterminate progress indicator primitive with live `set-value` updates.
 */
final class ProgressComponent extends AbstractDashboardComponent
{
    /** @var list<string> */
    private const TONES = ['accent', 'success', 'warning', 'danger'];

    /** @var list<string> */
    private const SIZES = ['sm', 'md', 'lg'];

    /** This primitive's runtime contract (`label`, `value`, `max`, `tone`, `size`, `indeterminate`, `set-value`). */
    public static function contract(): ComponentContract
    {
        return new ComponentContract(
            name: 'progress',
            contractVersion: '0.29.0',
            summary: 'Determinate or indeterminate linear progress indicator.',
            designContract: '@milpa/design:primitives/milpa-progress.contract.json',
            defaultTemplate: 'components/progress.latte',
            propsSchema: [
                'label' => ['type' => 'string', 'required' => false],
                'value' => ['type' => 'number', 'default' => 0],
                'max' => ['type' => 'number', 'default' => 100],
                'tone' => ['type' => 'string', 'default' => 'accent', 'enum' => self::TONES],
                'size' => ['type' => 'string', 'default' => 'md', 'enum' => self::SIZES],
                'indeterminate' => ['type' => 'boolean', 'default' => false],
                'showValue' => ['type' => 'boolean', 'default' => true],
            ],
            stateSchema: [
                'value' => ['type' => 'number'],
                'max' => ['type' => 'number'],
                'indeterminate' => ['type' => 'boolean'],
            ],
            actions: [
                'set-value' => new ActionContract(
                    summary: 'Update the progress value, maximum bound, or indeterminate flag.',
                    mutating: false,
                    payload: ['value' => 'number', 'max' => 'number', 'indeterminate' => 'boolean'],
                ),
            ],
        );
    }

    protected function initialData(array $props): array
    {
        $max = self::clampMax($props['max'] ?? 100);
        $value = self::clampValue($props['value'] ?? 0, $max);

        return [
            'value' => $value,
            'max' => $max,
            'indeterminate' => $this->boolProp($props['indeterminate'] ?? false),
        ];
    }

    protected function meta(array $props): array
    {
        $tone = (string) ($props['tone'] ?? 'accent');
        $size = (string) ($props['size'] ?? 'md');

        return [
            'label' => (string) ($props['label'] ?? ''),
            'tone' => \in_array($tone, self::TONES, true) ? $tone : 'accent',
            'size' => \in_array($size, self::SIZES, true) ? $size : 'md',
            'showValue' => $this->boolProp($props['showValue'] ?? true),
        ];
    }

    /**
     * Handles the declared `set-value` action by clamping `value` within `[0, max]`.
     */
    public function handle(InteractionRequest $request): InteractionResult
    {
        if ($request->action !== 'set-value') {
            return parent::handle($request);
        }

        return LiveEventEmitter::withHandling(
            $this->dispatcher,
            $request,
            function () use ($request): InteractionResult {
                $data = $request->state->data;
                $max = \array_key_exists('max', $request->payload)
                    ? self::clampMax($request->payload['max'])
                    : self::clampMax($data['max'] ?? 100);
                $value = \array_key_exists('value', $request->payload)
                    ? self::clampValue($request->payload['value'], $max)
                    : self::clampValue($data['value'] ?? 0, $max);
                $indeterminate = \array_key_exists('indeterminate', $request->payload)
                    ? $this->boolProp($request->payload['indeterminate'])
                    : (bool) ($data['indeterminate'] ?? false);

                $state = $request->state;

                return new InteractionResult(
                    state: new StateSnapshot(
                        componentId: $state->componentId,
                        componentName: $state->componentName,
                        version: $state->version,
                        data: [
                            'value' => $value,
                            'max' => $max,
                            'indeterminate' => $indeterminate,
                        ],
                        meta: $state->meta,
                    ),
                );
            },
        );
    }

    private static function clampMax(mixed $raw): float
    {
        $val = is_numeric($raw) ? (float) $raw : 100.0;

        return $val > 0.0 ? $val : 100.0;
    }

    private static function clampValue(mixed $raw, float $max): float
    {
        $val = is_numeric($raw) ? (float) $raw : 0.0;

        return max(0.0, min($max, $val));
    }
}
