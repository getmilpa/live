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

namespace Milpa\Live\Tests\Components;

use Milpa\Live\Components\Primitives\BadgeComponent;
use Milpa\Live\Components\Primitives\CalloutComponent;
use Milpa\Live\Components\Primitives\DisclosureComponent;
use Milpa\Live\Components\Primitives\ProgressComponent;
use Milpa\Live\Components\Primitives\StackComponent;
use Milpa\Live\Components\Primitives\TabsComponent;
use Milpa\Live\ValueObjects\ComponentContext;
use Milpa\Live\ValueObjects\InteractionRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(StackComponent::class)]
#[CoversClass(BadgeComponent::class)]
#[CoversClass(CalloutComponent::class)]
#[CoversClass(ProgressComponent::class)]
#[CoversClass(TabsComponent::class)]
#[CoversClass(DisclosureComponent::class)]
final class PrimitivesComponentsTest extends TestCase
{
    public function testStackBadgeAndCalloutNormalizeProps(): void
    {
        $ctx = new ComponentContext('prim-1');

        $stack = (new StackComponent())->mount([
            'direction' => 'horizontal',
            'gap' => 'xl',
            'align' => 'baseline',
            'justify' => 'evenly',
            'wrap' => 'true',
            'dividers' => 1,
        ], $ctx);
        self::assertSame('horizontal', $stack->meta['direction']);
        self::assertSame('xl', $stack->meta['gap']);
        self::assertSame('baseline', $stack->meta['align']);
        self::assertSame('evenly', $stack->meta['justify']);
        self::assertTrue($stack->meta['wrap']);
        self::assertTrue($stack->meta['dividers']);

        $badge = (new BadgeComponent())->mount(['label' => 'Active', 'tone' => 'invalid-tone', 'size' => 'sm', 'dot' => true], $ctx);
        self::assertSame('Active', $badge->meta['label']);
        self::assertSame('neutral', $badge->meta['tone']);
        self::assertSame('sm', $badge->meta['size']);
        self::assertTrue($badge->meta['dot']);

        $callout = (new CalloutComponent())->mount(['title' => 'Overdue', 'body' => 'Check billing.', 'tone' => 'danger'], $ctx);
        self::assertSame('danger', $callout->meta['tone']);
        self::assertSame('assertive', $callout->meta['urgency']);
    }

    public function testProgressClampsValuesAndHandlesSetValue(): void
    {
        $component = new ProgressComponent();
        $state = $component->mount(['label' => 'Workout', 'value' => 150, 'max' => 100, 'tone' => 'success', 'size' => 'lg'], new ComponentContext('prog-1'));

        self::assertSame(100.0, $state->data['value']);
        self::assertSame(100.0, $state->data['max']);
        self::assertSame('lg', $state->meta['size']);

        $updated = $component->handle(new InteractionRequest(
            componentId: 'prog-1',
            componentName: 'progress',
            action: 'set-value',
            payload: ['value' => 45, 'indeterminate' => true],
            state: $state,
        ));
        self::assertSame([], $updated->errors);
        self::assertSame(45.0, $updated->state->data['value']);
        self::assertTrue($updated->state->data['indeterminate']);
    }

    public function testTabsSwitchesActiveTabAndRefusesDisabledOrUnknownTabs(): void
    {
        $component = new TabsComponent();
        $state = $component->mount([
            'variant' => 'pill',
            'size' => 'sm',
            'orientation' => 'vertical',
            'busy' => true,
            'tabs' => [
                ['id' => 'overview', 'label' => 'Overview', 'content' => 'Summary'],
                ['id' => 'prs', 'label' => 'PRs', 'content' => '1RM history', 'badge' => '4'],
                ['id' => 'locked', 'label' => 'Billing', 'disabled' => true],
            ],
        ], new ComponentContext('tabs-1'));

        self::assertSame('overview', $state->data['activeTab']);
        self::assertSame('pill', $state->meta['variant']);
        self::assertSame('sm', $state->meta['size']);
        self::assertSame('vertical', $state->meta['orientation']);
        self::assertTrue($state->meta['busy']);
        self::assertSame([], $state->meta['tabs'][0]['children']);
        self::assertSame([], $state->meta['tabs'][1]['children']);
        self::assertSame([], $state->meta['tabs'][2]['children']);

        $selected = $component->handle(new InteractionRequest(
            componentId: 'tabs-1',
            componentName: 'tabs',
            action: 'select',
            state: $state,
            payload: ['tab' => 'prs'],
        ));
        self::assertSame([], $selected->errors);
        self::assertSame('prs', $selected->state->data['activeTab']);

        $disabled = $component->handle(new InteractionRequest(
            componentId: 'tabs-1',
            componentName: 'tabs',
            action: 'select',
            state: $selected->state,
            payload: ['tab' => 'locked'],
        ));
        self::assertArrayHasKey('tab', $disabled->errors);
        self::assertSame('prs', $disabled->state->data['activeTab']);

        $unknown = $component->handle(new InteractionRequest(
            componentId: 'tabs-1',
            componentName: 'tabs',
            action: 'select',
            state: $selected->state,
            payload: ['tab' => 'ghost'],
        ));
        self::assertArrayHasKey('tab', $unknown->errors);
    }

    public function testDisclosureTogglesAndAcceptsExplicitOpenState(): void
    {
        $component = new DisclosureComponent();
        $state = $component->mount([
            'title' => 'Advanced metrics',
            'body' => 'RPE & tonnage',
            'name' => 'profile-accordion',
            'appearance' => 'card',
        ], new ComponentContext('disc-1'));
        self::assertFalse($state->data['open']);
        self::assertSame('profile-accordion', $state->meta['name']);
        self::assertSame('card', $state->meta['appearance']);

        $opened = $component->handle(new InteractionRequest(
            componentId: 'disc-1',
            componentName: 'disclosure',
            action: 'toggle',
            state: $state,
            payload: [],
        ));
        self::assertTrue($opened->state->data['open']);

        $closed = $component->handle(new InteractionRequest(
            componentId: 'disc-1',
            componentName: 'disclosure',
            action: 'toggle',
            state: $opened->state,
            payload: ['open' => false],
        ));
        self::assertFalse($closed->state->data['open']);

        $unknown = $component->handle(new InteractionRequest('disc-1', 'disclosure', 'nope', $closed->state));
        self::assertArrayHasKey('action', $unknown->errors);
    }

    public function testUnknownActionsAndEdgeTabsAreHandledSafely(): void
    {
        $prog = new ProgressComponent();
        $progState = $prog->mount(['value' => -10, 'max' => 0], new ComponentContext('p-2'));
        self::assertSame(0.0, $progState->data['value']);
        self::assertSame(100.0, $progState->data['max']);
        self::assertArrayHasKey('action', $prog->handle(new InteractionRequest('p-2', 'progress', 'bogus', $progState))->errors);

        $tabs = new TabsComponent();
        $tabsState = $tabs->mount([
            'activeTab' => 'second',
            'tabs' => [
                'ignored-scalar',
                ['id' => 'first', 'label' => 'First', 'disabled' => true],
                ['id' => 'second', 'label' => 'Second'],
                ['id' => 'second', 'label' => 'Duplicate'],
            ],
        ], new ComponentContext('t-2'));
        self::assertSame('second', $tabsState->data['activeTab']);
        self::assertCount(2, $tabsState->meta['tabs']);
        self::assertArrayHasKey('action', $tabs->handle(new InteractionRequest('t-2', 'tabs', 'bogus', $tabsState))->errors);
    }
}
