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
use Milpa\Live\ValueObjects\ChildNode;
use Milpa\Live\ValueObjects\ComponentContract;
use Milpa\Live\ValueObjects\InteractionRequest;
use Milpa\Live\ValueObjects\InteractionResult;
use Milpa\Live\ValueObjects\StateSnapshot;

/**
 * Accessible tabbed panel switcher primitive (`tabs`, `activeTab`, `variant`, `select` action).
 */
final class TabsComponent extends AbstractDashboardComponent
{
    /** @var list<string> */
    private const VARIANTS = ['line', 'pill'];

    /** @var list<string> */
    private const SIZES = ['sm', 'md'];

    /** @var list<string> */
    private const ORIENTATIONS = ['horizontal', 'vertical'];

    /** This primitive's runtime contract (`tabs`, `activeTab`, `variant`, `size`, `orientation`, `busy`, `select` action). */
    public static function contract(): ComponentContract
    {
        return new ComponentContract(
            name: 'tabs',
            contractVersion: '0.29.0',
            summary: 'Accessible tabbed panel container with stateful tab selection.',
            designContract: '@milpa/design:components/milpa-tabs.contract.json',
            defaultTemplate: 'components/tabs.latte',
            propsSchema: [
                'tabs' => [
                    'type' => 'array',
                    'required' => true,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'string'],
                            'label' => ['type' => 'string'],
                            'content' => ['type' => 'string'],
                            'badge' => ['type' => 'string'],
                            'disabled' => ['type' => 'boolean'],
                            'children' => ['type' => 'array', 'required' => false],
                        ],
                    ],
                ],
                'activeTab' => ['type' => 'string', 'required' => false],
                'variant' => ['type' => 'string', 'default' => 'line', 'enum' => self::VARIANTS],
                'size' => ['type' => 'string', 'default' => 'md', 'enum' => self::SIZES],
                'orientation' => ['type' => 'string', 'default' => 'horizontal', 'enum' => self::ORIENTATIONS],
                'busy' => ['type' => 'boolean', 'default' => false],
            ],
            stateSchema: [
                'activeTab' => ['type' => 'string'],
            ],
            actions: [
                'select' => new ActionContract(
                    summary: 'Switch the currently active tab to one of the declared non-disabled tab IDs.',
                    mutating: false,
                    payload: ['tab' => 'string'],
                ),
            ],
        );
    }

    protected function initialData(array $props): array
    {
        $tabs = $this->normalizeTabs($props['tabs'] ?? []);
        $requested = isset($props['activeTab']) && \is_string($props['activeTab']) ? $props['activeTab'] : '';

        return [
            'activeTab' => $this->resolveActiveTab($tabs, $requested),
        ];
    }

    protected function meta(array $props): array
    {
        $variant = (string) ($props['variant'] ?? 'line');
        $size = (string) ($props['size'] ?? 'md');
        $orientation = (string) ($props['orientation'] ?? 'horizontal');

        return [
            'tabs' => $this->normalizeTabs($props['tabs'] ?? []),
            'variant' => \in_array($variant, self::VARIANTS, true) ? $variant : 'line',
            'size' => \in_array($size, self::SIZES, true) ? $size : 'md',
            'orientation' => \in_array($orientation, self::ORIENTATIONS, true) ? $orientation : 'horizontal',
            'busy' => $this->boolProp($props['busy'] ?? false),
        ];
    }

    /**
     * Handles the declared `select` action, refusing unknown or disabled tab IDs.
     */
    public function handle(InteractionRequest $request): InteractionResult
    {
        if ($request->action !== 'select') {
            return parent::handle($request);
        }

        return LiveEventEmitter::withHandling(
            $this->dispatcher,
            $request,
            static function () use ($request): InteractionResult {
                $target = \is_scalar($request->payload['tab'] ?? null) ? (string) $request->payload['tab'] : '';
                $tabs = \is_array($request->state->meta['tabs'] ?? null) ? $request->state->meta['tabs'] : [];

                foreach ($tabs as $tab) {
                    if (!\is_array($tab) || ($tab['id'] ?? null) !== $target) {
                        continue;
                    }
                    if (($tab['disabled'] ?? false) === true) {
                        return new InteractionResult(
                            state: $request->state,
                            errors: ['tab' => sprintf('Tab "%s" is disabled.', $target)],
                        );
                    }

                    $state = $request->state;

                    return new InteractionResult(
                        state: new StateSnapshot(
                            componentId: $state->componentId,
                            componentName: $state->componentName,
                            version: $state->version,
                            data: array_merge($state->data, ['activeTab' => $target]),
                            meta: $state->meta,
                        ),
                    );
                }

                return new InteractionResult(
                    state: $request->state,
                    errors: ['tab' => sprintf('Unknown tab "%s".', $target)],
                );
            },
        );
    }

    /**
     * @return list<array{id: string, label: string, content: string, badge: string, disabled: bool, children: list<array{component: string, props: array<string, mixed>, children: list<mixed>}>}>
     */
    private function normalizeTabs(mixed $raw): array
    {
        if (!\is_array($raw)) {
            return [];
        }

        $tabs = [];
        $seen = [];
        foreach ($raw as $index => $item) {
            if (!\is_array($item)) {
                continue;
            }
            $id = trim((string) ($item['id'] ?? ('tab-' . $index)));
            if ($id === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;

            $children = [];
            if (\array_key_exists('children', $item) && $item['children'] !== null) {
                $children = ChildNode::normalizeList($item['children']);
            }

            $tabs[] = [
                'id' => $id,
                'label' => (string) ($item['label'] ?? $id),
                'content' => (string) ($item['content'] ?? ''),
                'badge' => (string) ($item['badge'] ?? ''),
                'disabled' => $this->boolProp($item['disabled'] ?? false),
                'children' => $children,
            ];
        }

        return $tabs;
    }

    /**
     * @param list<array{id: string, label: string, content: string, badge: string, disabled: bool, children: list<array{component: string, props: array<string, mixed>, children: list<mixed>}>}> $tabs
     */
    private function resolveActiveTab(array $tabs, string $requested): string
    {
        if ($requested !== '') {
            foreach ($tabs as $tab) {
                if ($tab['id'] === $requested && !$tab['disabled']) {
                    return $tab['id'];
                }
            }
        }

        foreach ($tabs as $tab) {
            if (!$tab['disabled']) {
                return $tab['id'];
            }
        }

        return $tabs[0]['id'] ?? '';
    }
}
