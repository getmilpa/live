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

namespace Milpa\Live\Tests\Schema;

use Milpa\Live\Schema\FormBinder;
use Milpa\Live\Schema\FormDefinition;
use Milpa\Live\Schema\InvalidSchemaException;
use Milpa\Live\Schema\SchemaFormParser;
use PHPUnit\Framework\TestCase;

final class FormatValidationTest extends TestCase
{
    public function testParserPreservesAndRoundTripsJsonSchemaFormats(): void
    {
        $parser = new SchemaFormParser();
        $definition = $parser->fromSchema('intake', [
            'type' => 'object',
            'properties' => [
                'email' => ['type' => 'string', 'format' => 'email'],
                'visit_date' => ['type' => 'string', 'format' => 'date'],
                'start_at' => ['type' => 'string', 'format' => 'date-time'],
                'external_id' => ['type' => 'string', 'format' => 'uuid'],
                'website' => ['type' => 'string', 'format' => 'uri'],
            ],
            'required' => ['email', 'visit_date', 'start_at', 'external_id', 'website'],
        ]);

        self::assertSame('email', $definition->fields[0]->constraints->format);
        self::assertSame('date', $definition->fields[1]->constraints->format);
        self::assertSame('date-time', $definition->fields[2]->constraints->format);
        self::assertSame('uuid', $definition->fields[3]->constraints->format);
        self::assertSame('uri', $definition->fields[4]->constraints->format);

        $roundTripped = FormDefinition::fromArray($definition->toArray());
        self::assertEquals($definition, $roundTripped);
    }

    public function testBinderRejectsInvalidFormatsIncludingImpossibleCalendarDates(): void
    {
        $definition = (new SchemaFormParser())->fromSchema('intake', [
            'type' => 'object',
            'properties' => [
                'email' => ['type' => 'string', 'format' => 'email'],
                'visit_date' => ['type' => 'string', 'format' => 'date'],
                'start_at' => ['type' => 'string', 'format' => 'date-time'],
                'external_id' => ['type' => 'string', 'format' => 'uuid'],
                'website' => ['type' => 'string', 'format' => 'uri'],
            ],
            'required' => ['email', 'visit_date', 'start_at', 'external_id', 'website'],
        ]);

        $binder = new FormBinder();

        $invalid = $binder->bind($definition, [
            'email' => 'not-an-email',
            'visit_date' => '2031-02-31',
            'start_at' => '2031-02-31T10:00:00Z',
            'external_id' => 'not-a-uuid',
            'website' => 'just-text',
        ]);

        self::assertFalse($invalid->validation->ok);
        self::assertSame('invalid_email', $invalid->validation->errors['email'][0]->code);
        self::assertSame('invalid_date', $invalid->validation->errors['visit_date'][0]->code);
        self::assertSame('invalid_date_time', $invalid->validation->errors['start_at'][0]->code);
        self::assertSame('invalid_uuid', $invalid->validation->errors['external_id'][0]->code);
        self::assertSame('invalid_uri', $invalid->validation->errors['website'][0]->code);

        $valid = $binder->bind($definition, [
            'email' => 'guest@example.test',
            'visit_date' => '2028-02-29',
            'start_at' => '2028-02-29T14:30:00Z',
            'external_id' => '550e8400-e29b-41d4-a716-446655440000',
            'website' => 'https://milpahq.com/docs',
        ]);

        self::assertTrue($valid->validation->ok);
        self::assertSame([], $valid->validation->errors);
    }

    public function testParserRejectsMalformedFormatDeclaration(): void
    {
        $this->expectException(InvalidSchemaException::class);

        (new SchemaFormParser())->fromSchema('bad', [
            'type' => 'object',
            'properties' => [
                'email' => ['type' => 'string', 'format' => 123],
            ],
        ]);
    }
}
