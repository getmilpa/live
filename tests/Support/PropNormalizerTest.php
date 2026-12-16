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

namespace Milpa\Live\Tests\Support;

use Milpa\Live\Components\Form\CheckboxComponent;
use Milpa\Live\Components\Form\InputComponent;
use Milpa\Live\Support\PropNormalizer;
use Milpa\Live\ValueObjects\ComponentContext;
use Milpa\Live\ValueObjects\InteractionRequest;
use PHPUnit\Framework\TestCase;

final class PropNormalizerTest extends TestCase
{
    public function testNormalizesBooleansAndExtraTruthyTokens(): void
    {
        self::assertTrue(PropNormalizer::bool(true));
        self::assertFalse(PropNormalizer::bool(false));
        self::assertTrue(PropNormalizer::bool('yes'));
        self::assertTrue(PropNormalizer::bool('on'));
        self::assertFalse(PropNormalizer::bool('false'));
        self::assertFalse(PropNormalizer::bool('multiple'));
        self::assertTrue(PropNormalizer::bool('multiple', ['multiple']));
    }

    public function testNormalizesOptionsFromJsonMapAndObjectLists(): void
    {
        $fromJson = PropNormalizer::options('[{"value":"mx","label":"Mexico","disabled":"disabled"}]');
        self::assertSame([['value' => 'mx', 'label' => 'Mexico', 'disabled' => true]], $fromJson);

        $fromMap = PropNormalizer::options(['es' => 'Spanish', 'en' => 'English']);
        self::assertSame([
            ['value' => 'es', 'label' => 'Spanish', 'disabled' => false],
            ['value' => 'en', 'label' => 'English', 'disabled' => false],
        ], $fromMap);

        self::assertSame([], PropNormalizer::options('not-json'));
        self::assertSame([], PropNormalizer::options(42));
    }

    public function testRequiredFieldSetsValidationErrorOnBlurAndClearsOnChange(): void
    {
        $input = new InputComponent();
        $state = $input->mount(['name' => 'email', 'label' => 'Email', 'required' => true], new ComponentContext('email'));

        $blurred = $input->handle(new InteractionRequest('email', 'input', 'blur', $state));
        self::assertTrue($blurred->state->data['touched']);
        self::assertSame('Email is required.', $blurred->state->data['error']);

        $changed = $input->handle(new InteractionRequest('email', 'input', 'change', $blurred->state, ['value' => 'a@b.c']));
        self::assertNull($changed->state->data['error']);

        $blurredValid = $input->handle(new InteractionRequest('email', 'input', 'blur', $changed->state));
        self::assertNull($blurredValid->state->data['error']);

        $checkbox = new CheckboxComponent();
        $cbState = $checkbox->mount(['name' => 'terms', 'required' => true], new ComponentContext('terms'));
        $cbBlur = $checkbox->handle(new InteractionRequest('terms', 'checkbox', 'blur', $cbState));
        self::assertSame('This field is required.', $cbBlur->state->data['error']);
    }
}
