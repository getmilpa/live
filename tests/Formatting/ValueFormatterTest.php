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

namespace Milpa\Live\Tests\Formatting;

use Milpa\Live\Formatting\FormatterId;
use Milpa\Live\Formatting\ValueFormatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FormatterId::class)]
#[CoversClass(ValueFormatter::class)]
final class ValueFormatterTest extends TestCase
{
    public function testCurrencyAndNumberFormatDeterministically(): void
    {
        self::assertSame('$1,250.50', ValueFormatter::format(1250.5, FormatterId::Currency));
        self::assertSame('-MX$49.00', ValueFormatter::format(-49, 'currency', ['currency' => 'MXN']));
        self::assertSame('1 250,00 €', ValueFormatter::format(1250, 'currency', [
            'currency' => 'EUR',
            'symbolPosition' => 'suffix',
            'thousandsSep' => ' ',
            'decimalSep' => ',',
        ]));
        self::assertSame('—', ValueFormatter::format('not-a-number', 'currency'));
        self::assertSame('$24.50', ValueFormatter::format(2450, FormatterId::Currency, ['currency' => 'USD', 'minorUnits' => true]));
        self::assertSame('-$24.50', ValueFormatter::format(-2450, FormatterId::Currency, ['currency' => 'USD', 'minorUnits' => true]));
        self::assertSame('$24.50', ValueFormatter::format(2450, FormatterId::Currency, ['currency' => 'USD', 'divisor' => 100]));
        self::assertSame('¥500', ValueFormatter::format(500, FormatterId::Currency, ['currency' => 'JPY', 'symbol' => '¥', 'decimals' => 0, 'minorUnits' => true]));
        self::assertSame('12,345 kg', ValueFormatter::format(12345, 'number', ['suffix' => ' kg']));
    }

    public function testPercentSupportsRatioAndDirectPercentScale(): void
    {
        self::assertSame('42.5%', ValueFormatter::format(0.425, FormatterId::Percent));
        self::assertSame('+12.3%', ValueFormatter::format(12.34, 'percent', ['scale' => 'percent', 'showSign' => true]));
        self::assertSame('-5.0%', ValueFormatter::format(-0.05, 'percent', ['showSign' => true]));
    }

    public function testDateAndDatetimeFormatExplicitTimezone(): void
    {
        self::assertSame('2026-12-15', ValueFormatter::format('2026-12-15T18:30:00Z', FormatterId::Date));
        self::assertSame(
            '2026-12-15 12:30',
            ValueFormatter::format('2026-12-15T18:30:00Z', FormatterId::Datetime, ['timezone' => 'America/Mexico_City']),
        );
        self::assertSame('N/A', ValueFormatter::format('invalid-date', FormatterId::Date, ['fallback' => 'N/A']));
    }

    public function testTruncateBadgeMapFallbackPluralMaskAndCase(): void
    {
        self::assertSame('Entrenam…', ValueFormatter::format('Entrenamiento funcional', FormatterId::Truncate, ['max' => 9]));
        self::assertSame('Short', ValueFormatter::format('Short', FormatterId::Truncate, ['max' => 20]));

        self::assertSame('Active', ValueFormatter::format('active', FormatterId::BadgeMap, [
            'map' => ['active' => 'Active', 'paused' => 'Paused'],
            'default' => 'Unknown',
        ]));
        self::assertSame('Unknown', ValueFormatter::format('other', FormatterId::BadgeMap, [
            'map' => ['active' => 'Active'],
            'default' => 'Unknown',
        ]));

        self::assertSame('None', ValueFormatter::format('', FormatterId::Fallback, ['text' => 'None']));
        self::assertSame('Present', ValueFormatter::format('Present', FormatterId::Fallback, ['text' => 'None']));

        self::assertSame('No sessions', ValueFormatter::format(0, FormatterId::Plural, ['zero' => 'No sessions', 'one' => '1 session', 'other' => '{count} sessions']));
        self::assertSame('1 session', ValueFormatter::format(1, FormatterId::Plural, ['one' => 'session', 'other' => 'sessions']));
        self::assertSame('5 sessions', ValueFormatter::format(5, FormatterId::Plural, ['one' => 'session', 'other' => 'sessions']));

        self::assertSame('••••4242', ValueFormatter::format('41114242', FormatterId::Mask, ['keepEnd' => 4]));
        self::assertSame('••••', ValueFormatter::format('1234', FormatterId::Mask, ['keepEnd' => 4]));

        self::assertSame('ÁGUILA', ValueFormatter::format('águila', FormatterId::Upper));
        self::assertSame('águila', ValueFormatter::format('ÁGUILA', FormatterId::Lower));
    }

    public function testStandaloneFormattersHaveAMultibyteFallback(): void
    {
        $manifest = json_decode((string) file_get_contents(\dirname(__DIR__, 2) . '/composer.json'), true, 512, \JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('symfony/polyfill-mbstring', $manifest['require']);
    }

    public function testCaseConversionAndTruncationRespectUtf8CharacterBoundaries(): void
    {
        $text = 'ÁRBOL DE CAFÉ';

        self::assertSame('árbol de café', ValueFormatter::format($text, 'lower'));
        self::assertSame($text, ValueFormatter::format('árbol de café', 'upper'));
        self::assertSame('ÁRBOL…', ValueFormatter::format($text, 'truncate', ['max' => 6]));
        self::assertSame($text, ValueFormatter::format($text, 'truncate', ['max' => 13]));
    }

    public function testUnknownFormatterIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown formatter');

        ValueFormatter::format('x', 'eval');
    }

    public function testFormatterIdExposesAllTwelveNames(): void
    {
        self::assertCount(12, FormatterId::names());
        self::assertContains('currency', FormatterId::names());
        self::assertContains('mask', FormatterId::names());
    }

    public function testHandlesEdgeCasesAcrossDateTruncateMaskAndNonScalars(): void
    {
        self::assertSame('2026-01-02', ValueFormatter::format(new \DateTimeImmutable('2026-01-02T00:00:00Z'), FormatterId::Date));
        self::assertSame('1970-01-01', ValueFormatter::format(0, FormatterId::Date, ['timezone' => 'Invalid/Zone']));
        self::assertSame('', ValueFormatter::format(null, FormatterId::Date));
        self::assertSame('—', ValueFormatter::format(INF, FormatterId::Number));
        self::assertSame('—', ValueFormatter::format(null, FormatterId::Percent));
        self::assertSame('ab', ValueFormatter::format('abcdef', FormatterId::Truncate, ['max' => 2, 'suffix' => '...']));
        self::assertSame('raw', ValueFormatter::format('raw', FormatterId::BadgeMap, ['map' => []]));
        self::assertSame('', ValueFormatter::format('', FormatterId::Mask));
        self::assertSame('ab**ef', ValueFormatter::format('abcdef', FormatterId::Mask, ['keepStart' => 2, 'keepEnd' => 2, 'char' => '*']));
        self::assertSame('TRUE', ValueFormatter::format(true, FormatterId::Upper));
        self::assertSame('false', ValueFormatter::format(false, FormatterId::Lower));
        self::assertSame('—', ValueFormatter::format(['nested'], FormatterId::Fallback));
    }
}
