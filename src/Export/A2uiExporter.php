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

namespace Milpa\Live\Export;

use Milpa\Live\ValueObjects\ChildNode;

/**
 * Opt-in Google A2UI 1.0 exporter translating a validated, closed-catalog {@see ChildNode} tree
 * into canonical A2UI v1.0 messages (`surfaceUpdate`, optional `dataModelUpdate`, `beginRendering`).
 *
 * Inherits all {@see ChildNode} bounds (`MAX_DEPTH`, `MAX_NODES`, zero raw HTML keys) and fails
 * closed on unknown component types or non-plain data model values.
 */
final class A2uiExporter
{
    public const string SPEC_VERSION = '1.0';
    public const string CATALOG_ID = 'milpa.a2ui.v1';

    /** @var list<string> */
    public const array SUPPORTED_COMPONENTS = [
        'action',
        'badge',
        'button',
        'callout',
        'checkbox',
        'disclosure',
        'divider',
        'heading',
        'input',
        'metric-card',
        'panel',
        'progress',
        'select',
        'stack',
        'tabs',
        'text',
        'textarea',
    ];

    /**
     * Exports `$root` and optional `$dataModel` into the ordered A2UI 1.0 message list.
     *
     * @param string               $surfaceId stable surface identifier (`[a-zA-Z0-9._-]{1,64}`)
     * @param ChildNode            $root      validated declarative UI tree
     * @param array<string, mixed> $dataModel optional plain data model attached via `dataModelUpdate`
     *
     * @return list<array<string, mixed>>
     *
     * @throws \InvalidArgumentException when `$surfaceId`, a component identifier, or `$dataModel` is invalid
     */
    public static function export(string $surfaceId, ChildNode $root, array $dataModel = []): array
    {
        if (preg_match('/^[a-zA-Z0-9._-]{1,64}$/', $surfaceId) !== 1) {
            throw new \InvalidArgumentException('A2UI surfaceId must match /^[a-zA-Z0-9._-]{1,64}$/.');
        }

        $components = [];
        $counter = 0;
        $rootId = self::visit($root, $components, $counter);

        $messages = [
            [
                'surfaceUpdate' => [
                    'surfaceId' => $surfaceId,
                    'components' => $components,
                ],
            ],
        ];

        if ($dataModel !== []) {
            $messages[] = [
                'dataModelUpdate' => [
                    'surfaceId' => $surfaceId,
                    'contents' => self::encodeDataMap($dataModel),
                ],
            ];
        }

        $messages[] = [
            'beginRendering' => [
                'surfaceId' => $surfaceId,
                'root' => $rootId,
                'catalogId' => self::CATALOG_ID,
            ],
        ];

        return $messages;
    }

    /**
     * Exports the A2UI 1.0 message stream as NDJSON lines for streaming clients.
     *
     * @param array<string, mixed> $dataModel
     */
    public static function toJsonLines(string $surfaceId, ChildNode $root, array $dataModel = []): string
    {
        $lines = [];
        foreach (self::export($surfaceId, $root, $dataModel) as $message) {
            $lines[] = json_encode($message, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * @param list<array{id: string, component: array<string, array<string, mixed>>}> $components
     */
    private static function visit(ChildNode $node, array &$components, int &$counter): string
    {
        $id = 'n' . $counter++;

        $childIds = [];
        foreach ($node->children as $child) {
            $childIds[] = self::visit($child, $components, $counter);
        }

        $mapped = self::mapComponent($node, $childIds, $components, $counter);
        $components[] = [
            'id' => $id,
            'component' => $mapped,
        ];

        return $id;
    }

    /**
     * @param list<string>                                                            $childIds
     * @param list<array{id: string, component: array<string, array<string, mixed>>}> $components
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapComponent(ChildNode $node, array $childIds, array &$components, int &$counter): array
    {
        $props = $node->props;

        return match ($node->component) {
            'stack' => self::mapStack($props, $childIds),
            'heading' => self::mapText($props, 'h2', 'text', 'label', 'title'),
            'badge' => self::mapText($props, 'caption', 'text', 'label', 'value'),
            'text' => self::mapText($props, 'body', 'text', 'value', 'label'),
            'progress' => self::mapLiteralText(self::formatProgress($props), 'caption'),
            'callout', 'panel', 'metric-card', 'disclosure' => self::mapCard($props, $childIds, $components, $counter),
            'button', 'action' => self::mapButton($props, $components, $counter),
            'input', 'textarea' => self::mapTextField($props, $node->component === 'textarea'),
            'checkbox' => self::mapCheckBox($props),
            'select' => self::mapSelect($props),
            'tabs' => self::mapTabs($childIds),
            'divider' => self::mapDivider(),
            default => throw new \InvalidArgumentException('Unsupported A2UI catalog component: ' . $node->component),
        };
    }

    /**
     * @param array<string, mixed> $props
     * @param list<string>         $childIds
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapStack(array $props, array $childIds): array
    {
        $container = ($props['direction'] ?? 'vertical') === 'horizontal' ? 'Row' : 'Column';

        return [
            $container => [
                'children' => ['explicitList' => $childIds],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapText(array $props, string $usageHint, string ...$keys): array
    {
        return self::mapLiteralText(self::stringProp($props, ...$keys), $usageHint);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function mapLiteralText(string $text, string $usageHint): array
    {
        return [
            'Text' => [
                'text' => ['literalString' => $text],
                'usageHint' => $usageHint,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapTextField(array $props, bool $longText): array
    {
        return [
            'TextField' => [
                'label' => ['literalString' => self::stringProp($props, 'label', 'name')],
                'text' => ['literalString' => self::stringProp($props, 'value')],
                'textFieldType' => $longText ? 'longText' : 'shortText',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapCheckBox(array $props): array
    {
        return [
            'CheckBox' => [
                'label' => ['literalString' => self::stringProp($props, 'label', 'name')],
                'value' => ['literalBoolean' => (bool) ($props['checked'] ?? false)],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapSelect(array $props): array
    {
        $selections = isset($props['value']) && \is_scalar($props['value']) ? [(string) $props['value']] : [];

        return [
            'MultipleChoice' => [
                'selections' => ['literalArray' => $selections],
                'options' => self::mapOptions($props['options'] ?? []),
                'maxAllowedSelections' => 1,
            ],
        ];
    }

    /**
     * @param list<string> $childIds
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapTabs(array $childIds): array
    {
        return [
            'Tabs' => [
                'tabItems' => array_map(
                    static fn (string $childId, int $i): array => [
                        'title' => ['literalString' => 'Tab ' . ($i + 1)],
                        'child' => $childId,
                    ],
                    $childIds,
                    array_keys($childIds),
                ),
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function mapDivider(): array
    {
        return ['Divider' => []];
    }

    /**
     * @param array<string, mixed>                                                    $props
     * @param list<string>                                                            $childIds
     * @param list<array{id: string, component: array<string, array<string, mixed>>}> $components
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapCard(array $props, array $childIds, array &$components, int &$counter): array
    {
        if (\count($childIds) === 1) {
            return ['Card' => ['child' => $childIds[0]]];
        }

        if (\count($childIds) > 1) {
            $colId = 'n' . $counter++;
            $components[] = [
                'id' => $colId,
                'component' => ['Column' => ['children' => ['explicitList' => $childIds]]],
            ];

            return ['Card' => ['child' => $colId]];
        }

        $textId = 'n' . $counter++;
        $summary = trim(implode(': ', array_filter([
            self::stringProp($props, 'title', 'label', 'summary'),
            self::stringProp($props, 'body', 'message', 'value'),
        ], static fn (string $s): bool => $s !== '')));

        $components[] = [
            'id' => $textId,
            'component' => self::mapLiteralText($summary, 'body'),
        ];

        return ['Card' => ['child' => $textId]];
    }

    /**
     * @param array<string, mixed>                                                    $props
     * @param list<array{id: string, component: array<string, array<string, mixed>>}> $components
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mapButton(array $props, array &$components, int &$counter): array
    {
        $labelId = 'n' . $counter++;
        $components[] = [
            'id' => $labelId,
            'component' => self::mapLiteralText(self::stringProp($props, 'label', 'text', 'action'), 'body'),
        ];

        $actionName = self::stringProp($props, 'action', 'invokes', 'name');

        return [
            'Button' => [
                'child' => $labelId,
                'action' => ['name' => $actionName !== '' ? $actionName : 'submit'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $props
     */
    private static function stringProp(array $props, string ...$keys): string
    {
        foreach ($keys as $key) {
            $val = $props[$key] ?? null;
            if (\is_scalar($val)) {
                return (string) $val;
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $props
     */
    private static function formatProgress(array $props): string
    {
        $label = self::stringProp($props, 'label');
        $val = isset($props['value']) && is_numeric($props['value']) ? (float) $props['value'] : 0.0;
        $max = isset($props['max']) && is_numeric($props['max']) && (float) $props['max'] > 0.0 ? (float) $props['max'] : 100.0;
        $pct = (int) round(($val / $max) * 100.0);

        return $label !== '' ? \sprintf('%s (%d%%)', $label, $pct) : \sprintf('%d%%', $pct);
    }

    /**
     * @return list<array{label: array{literalString: string}, value: string}>
     */
    private static function mapOptions(mixed $raw): array
    {
        if (!\is_array($raw)) {
            return [];
        }

        $options = [];
        foreach ($raw as $key => $value) {
            if (\is_array($value) && isset($value['value']) && \is_scalar($value['value'])) {
                $valStr = (string) $value['value'];
                $labelStr = isset($value['label']) && \is_scalar($value['label']) ? (string) $value['label'] : $valStr;
                $options[] = ['label' => ['literalString' => $labelStr], 'value' => $valStr];
            } elseif (\is_scalar($value)) {
                $options[] = ['label' => ['literalString' => (string) $value], 'value' => (string) $key];
            }
        }

        return $options;
    }

    /**
     * @param array<string, mixed> $map
     *
     * @return list<array<string, mixed>>
     */
    private static function encodeDataMap(array $map): array
    {
        ksort($map, \SORT_STRING);
        $entries = [];
        foreach ($map as $key => $value) {
            if ($key === '') {
                throw new \InvalidArgumentException('A2UI data model keys must be non-empty strings.');
            }
            $entries[] = self::encodeDataEntry($key, $value);
        }

        return $entries;
    }

    /**
     * @return array<string, mixed>
     */
    private static function encodeDataEntry(string $key, mixed $value): array
    {
        if (\is_string($value)) {
            return ['key' => $key, 'valueString' => $value];
        }
        if (\is_bool($value)) {
            return ['key' => $key, 'valueBoolean' => $value];
        }
        if (\is_int($value) || (\is_float($value) && is_finite($value))) {
            return ['key' => $key, 'valueNumber' => $value];
        }
        if (\is_array($value)) {
            $nested = [];
            foreach ($value as $k => $v) {
                $nested[(string) $k] = $v;
            }

            return ['key' => $key, 'valueMap' => self::encodeDataMap($nested)];
        }

        throw new \InvalidArgumentException(\sprintf('A2UI data model value for "%s" must be scalar or plain array.', $key));
    }
}
