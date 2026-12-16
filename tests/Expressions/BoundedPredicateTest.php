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

namespace Milpa\Live\Tests\Expressions;

use Milpa\Live\Expressions\BoundedPredicate;
use Milpa\Live\Expressions\InvalidPredicateException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BoundedPredicate::class)]
#[CoversClass(InvalidPredicateException::class)]
final class BoundedPredicateTest extends TestCase
{
    public function testEvaluatesComparisonsCombinatorsMembershipEmptyAndScopes(): void
    {
        $data = [
            'athlete' => ['tier' => 'pro', 'sessions' => 12, 'notes' => '   '],
            'tags' => ['strength', 'mobility'],
        ];
        $scopes = ['billing:read', 'athletes:*'];

        $expr = [
            'and' => [
                ['eq' => [['var' => 'athlete.tier'], 'pro']],
                ['gte' => [['var' => 'athlete.sessions'], 10]],
                ['in' => ['strength', ['var' => 'tags']]],
                ['isEmpty' => ['var' => 'athlete.notes']],
                ['hasScope' => 'athletes:edit'],
                ['not' => ['eq' => [['var' => 'athlete.tier'], 'free']]],
            ],
        ];

        self::assertTrue(BoundedPredicate::evaluate($expr, $data, $scopes));
        self::assertFalse(BoundedPredicate::evaluate(['hasScope' => 'billing:refund'], $data, $scopes));
        self::assertTrue(BoundedPredicate::evaluate([
            'or' => [
                ['lt' => [['var' => 'athlete.sessions'], 5]],
                ['gt' => [['var' => 'athlete.sessions'], 10]],
            ],
        ], $data));
    }

    public function testUncomparableNullDoesNotSatisfyOrderedInequalities(): void
    {
        self::assertFalse(BoundedPredicate::evaluate(['lt' => [['var' => 'missing'], 10]], []));
        self::assertFalse(BoundedPredicate::evaluate(['lte' => [['var' => 'missing'], 10]], []));
        self::assertFalse(BoundedPredicate::evaluate(['gt' => [['var' => 'missing'], 10]], []));
        self::assertFalse(BoundedPredicate::evaluate(['gte' => [['var' => 'missing'], 10]], []));
        self::assertTrue(BoundedPredicate::evaluate(['neq' => [['var' => 'missing'], 10]], []));
    }

    public function testRefusesUnknownOperatorsAndPrototypeSegments(): void
    {
        try {
            BoundedPredicate::validate(['eval' => ['1+1']]);
            self::fail('Expected unknown operator to be refused.');
        } catch (InvalidPredicateException $e) {
            self::assertStringContainsString('Unknown predicate operator', $e->getMessage());
        }

        $this->expectException(InvalidPredicateException::class);
        BoundedPredicate::validate(['eq' => [['var' => 'user.__proto__.admin'], true]]);
    }

    public function testRefusesExcessiveNestingDepthAndNodeBudget(): void
    {
        // Depth 7 exceeds MAX_DEPTH = 6.
        $deep = ['not' => ['not' => ['not' => ['not' => ['not' => ['not' => ['isEmpty' => '']]]]]]];
        try {
            BoundedPredicate::validate($deep);
            self::fail('Expected excessive depth to be refused.');
        } catch (InvalidPredicateException $e) {
            self::assertStringContainsString('maximum nesting depth', $e->getMessage());
        }

        // 12 comparisons * 3 nodes + 1 root = 37 nodes > MAX_NODES (32).
        $children = [];
        for ($i = 0; $i < 12; $i++) {
            $children[] = ['eq' => [['var' => 'a'], $i]];
        }
        $this->expectException(InvalidPredicateException::class);
        $this->expectExceptionMessage('maximum node budget');
        BoundedPredicate::validate(['or' => $children]);
    }

    public function testHandlesStringOrderingWildcardScopesAndValidationGuards(): void
    {
        self::assertTrue(BoundedPredicate::evaluate(['lt' => ['alpha', 'beta']]));
        self::assertTrue(BoundedPredicate::evaluate(['lte' => [5, 5.0]]));
        self::assertTrue(BoundedPredicate::evaluate(['in' => ['a', ['a', 'b']]]));
        self::assertFalse(BoundedPredicate::evaluate(['in' => ['a', ['var' => 'notList']]], ['notList' => 'abc']));
        self::assertTrue(BoundedPredicate::evaluate(['hasScope' => ['any:op']], [], ['*']));
        self::assertTrue(BoundedPredicate::evaluate(['not' => [['isEmpty' => 'ok']]]));
        self::assertFalse(BoundedPredicate::evaluate(['or' => [['eq' => [1, 2]]]]));

        $invalid = [
            [],
            ['eq' => [1]],
            ['and' => []],
            ['and' => ['not-an-array']],
            ['and' => array_fill(0, 17, ['isEmpty' => ''])],
            ['not' => 'scalar'],
            ['in' => ['a']],
            ['in' => ['a', 'not-a-list']],
            ['in' => ['a', range(1, 65)]],
            ['in' => ['a', [['nested']]]],
            ['hasScope' => ''],
            ['eq' => [['var' => ''], 1]],
            ['eq' => [['var' => 'a.b.c.d.e.f.g'], 1]],
            ['eq' => [['bad' => 1], 1]],
        ];

        foreach ($invalid as $expr) {
            try {
                BoundedPredicate::validate($expr);
                self::fail('Expected invalid predicate to throw.');
            } catch (InvalidPredicateException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
