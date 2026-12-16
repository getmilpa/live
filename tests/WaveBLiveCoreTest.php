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

namespace Milpa\Live\Tests;

use Milpa\Live\Components\Dashboard\DataTableComponent;
use Milpa\Live\Components\Dashboard\MetricCardComponent;
use Milpa\Live\ValueObjects\ComponentContext;
use Milpa\Live\ValueObjects\ComponentContract;
use Milpa\Live\ValueObjects\InteractionRequest;
use Milpa\Live\ValueObjects\OperationInvocationResult;
use PHPUnit\Framework\TestCase;

/**
 * Verifies Wave B fixes in `milpa/live` (greenhouse decisions/0650):
 * - MetricCardComponent handles its declared `set-value` action.
 * - ComponentContract::actionContract() preserves `invokes`, `summary`, `mutating`, `namedTarget` from array specs.
 * - `data-table.php` provides localized `selection` label in `en` and `es`.
 * - OperationInvocationResult factories carry structured outcomes.
 */
final class WaveBLiveCoreTest extends TestCase
{
    public function testMetricCardHandlesSetValueActionAndRejectsUnknownActions(): void
    {
        $component = new MetricCardComponent();
        $state = $component->mount(
            ['title' => 'MRR', 'value' => '$10k', 'delta' => '+2%', 'trend' => 'up'],
            new ComponentContext('kpi-1'),
        );

        $updated = $component->handle(new InteractionRequest(
            componentId: 'kpi-1',
            componentName: 'metric-card',
            action: 'set-value',
            state: $state,
            payload: ['value' => '$12k', 'delta' => '+20%', 'trend' => 'up'],
        ));

        self::assertSame([], $updated->errors);
        self::assertSame('$12k', $updated->state->data['value']);
        self::assertSame('+20%', $updated->state->data['delta']);
        self::assertSame('up', $updated->state->data['trend']);

        // Invalid trend clamps safely to neutral; unspecified fields remain intact
        $partial = $component->handle(new InteractionRequest(
            componentId: 'kpi-1',
            componentName: 'metric-card',
            action: 'set-value',
            state: $updated->state,
            payload: ['trend' => 'sideways'],
        ));
        self::assertSame('$12k', $partial->state->data['value']);
        self::assertSame('neutral', $partial->state->data['trend']);

        $rejected = $component->handle(new InteractionRequest(
            componentId: 'kpi-1',
            componentName: 'metric-card',
            action: 'unknown-action',
            state: $state,
            payload: [],
        ));
        self::assertArrayHasKey('action', $rejected->errors);
    }

    public function testComponentContractNormalizesInvokesFromArrayActionSpec(): void
    {
        $contract = new ComponentContract(
            name: 'approve-panel',
            contractVersion: '1.0.0',
            actions: [
                'approve' => [
                    'summary' => 'Approve order',
                    'mutating' => true,
                    'invokes' => 'orders:approve',
                    'namedTarget' => 'order_id',
                    'payload' => ['order_id' => 'string'],
                ],
            ],
        );

        $action = $contract->action('approve');
        self::assertNotNull($action);
        self::assertSame('orders:approve', $action->invokes);
        self::assertSame('Approve order', $action->summary);
        self::assertTrue($action->mutating);
        self::assertSame('order_id', $action->namedTarget);
    }

    public function testDataTableCatalogProvidesLocalizedSelectionHeader(): void
    {
        $catalogPath = DataTableComponent::contract()->presentation()->messages;
        self::assertNotNull($catalogPath);
        /** @var array<string, array<string, string>> $catalog */
        $catalog = require $catalogPath;

        self::assertSame('Selection', $catalog['en']['selection']);
        self::assertSame('Selección', $catalog['es']['selection']);
    }

    public function testOperationInvocationResultFactories(): void
    {
        $ok = OperationInvocationResult::ok(['approved' => true]);
        self::assertTrue($ok->allowed);
        self::assertSame(200, $ok->statusCode);
        self::assertSame(['approved' => true], $ok->data);

        $refused = OperationInvocationResult::refused(403, 'forbidden', 'Missing scope', ['scope' => 'orders:approve']);
        self::assertFalse($refused->allowed);
        self::assertSame(403, $refused->statusCode);
        self::assertSame('forbidden', $refused->code);
        self::assertSame(['scope' => 'orders:approve'], $refused->errors);
    }
}
