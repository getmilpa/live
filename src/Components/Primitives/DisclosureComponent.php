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
 * Progressive-disclosure collapsible panel primitive (`title`, `summary`, `body`, `open`, `toggle`).
 */
final class DisclosureComponent extends AbstractDashboardComponent
{
    /** @var list<string> */
    private const APPEARANCES = ['bordered', 'ghost', 'card'];

    /** This primitive's runtime contract (`title`, `summary`, `body`, `open`, `name`, `appearance`, `toggle` action). */
    public static function contract(): ComponentContract
    {
        return new ComponentContract(
            name: 'disclosure',
            contractVersion: '0.29.0',
            summary: 'Collapsible progressive-disclosure panel.',
            designContract: '@milpa/design:primitives/milpa-disclosure.contract.json',
            defaultTemplate: 'components/disclosure.latte',
            propsSchema: [
                'title' => ['type' => 'string', 'required' => true],
                'summary' => ['type' => 'string', 'required' => false],
                'body' => ['type' => 'string', 'required' => false],
                'open' => ['type' => 'boolean', 'default' => false],
                'name' => ['type' => 'string', 'required' => false],
                'appearance' => ['type' => 'string', 'default' => 'bordered', 'enum' => self::APPEARANCES],
                'childrenHtml' => ['type' => 'string', 'required' => false],
            ],
            stateSchema: [
                'open' => ['type' => 'boolean'],
            ],
            actions: [
                'toggle' => new ActionContract(
                    summary: 'Expand or collapse the disclosure panel.',
                    mutating: false,
                    payload: ['open' => 'boolean'],
                ),
            ],
        );
    }

    protected function initialData(array $props): array
    {
        return [
            'open' => $this->boolProp($props['open'] ?? false),
        ];
    }

    protected function meta(array $props): array
    {
        $appearance = (string) ($props['appearance'] ?? 'bordered');

        return [
            'summary' => (string) ($props['summary'] ?? ''),
            'body' => (string) ($props['body'] ?? ''),
            'name' => trim((string) ($props['name'] ?? '')),
            'appearance' => \in_array($appearance, self::APPEARANCES, true) ? $appearance : 'bordered',
        ];
    }

    /**
     * Handles the declared `toggle` action: sets `open` when explicitly supplied, otherwise flips it.
     */
    public function handle(InteractionRequest $request): InteractionResult
    {
        if ($request->action !== 'toggle') {
            return parent::handle($request);
        }

        return LiveEventEmitter::withHandling(
            $this->dispatcher,
            $request,
            function () use ($request): InteractionResult {
                $current = (bool) ($request->state->data['open'] ?? false);
                $next = \array_key_exists('open', $request->payload)
                    ? $this->boolProp($request->payload['open'])
                    : !$current;

                $state = $request->state;

                return new InteractionResult(
                    state: new StateSnapshot(
                        componentId: $state->componentId,
                        componentName: $state->componentName,
                        version: $state->version,
                        data: array_merge($state->data, ['open' => $next]),
                        meta: $state->meta,
                    ),
                );
            },
        );
    }
}
