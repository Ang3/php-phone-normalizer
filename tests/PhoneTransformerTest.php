<?php

/*
 * This file is part of package ang3/php-etl-phone-transformer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Bridge\Phone\Tests;

use Ang3\Component\ETL\Bridge\Phone\PhoneTransformer;
use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Exception\EtlException;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use libphonenumber\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneTransformerTest extends TestCase
{
    private const FRANCE = ['FR', 'GP', 'MQ', 'GF', 'RE', 'YT'];

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'national number' => ['06 12 34 56 78', ['regions' => ['FR']], '+33612345678'];
        yield 'dots and labels' => ['Tél. : 06.12.34.56.78', ['regions' => ['FR']], '+33612345678'];
        yield 'unicode spaces and dashes' => ["06\u{00A0}12\u{2013}34 56\u{202F}78", ['regions' => ['FR']], '+33612345678'];
        yield 'international number without region' => ['+33 6 12 34 56 78', [], '+33612345678'];
        yield 'international prefix' => ['0033 6 12 34 56 78', ['regions' => ['FR']], '+33612345678'];
        yield 'overseas mobile found in the candidate regions' => ['0690 12 34 56', ['regions' => self::FRANCE], '+590690123456'];
        yield 'Reunion landline' => ['0262 12 34 56', ['regions' => self::FRANCE], '+262262123456'];
        yield 'integer value' => [612345678, ['regions' => ['FR']], '+33612345678'];
        yield 'international format' => ['0612345678', ['regions' => ['FR'], 'format' => 'international'], '+33 6 12 34 56 78'];
        yield 'national format' => ['+33612345678', ['format' => 'national'], '06 12 34 56 78'];
        yield 'rfc3966 format' => ['+33612345678', ['format' => 'rfc3966'], 'tel:+33-6-12-34-56-78'];
        yield 'region of the number' => ['0690 12 34 56', ['regions' => self::FRANCE, 'format' => 'region'], 'GP'];
        yield 'type of the number' => ['0612345678', ['regions' => ['FR'], 'format' => 'type'], 'mobile'];
        yield 'first of several' => ['06 12 34 56 78 / 01 23 45 67 89', ['regions' => ['FR'], 'multiple' => 'first'], '+33612345678'];
        yield 'list of several' => ['06 12 34 56 78 ; 01 23 45 67 89', ['regions' => ['FR'], 'multiple' => 'list'], ['+33612345678', '+33123456789']];
        yield 'accepted type' => ['0612345678', ['regions' => ['FR'], 'types' => ['mobile']], '+33612345678'];
        yield 'invalid to null' => ['12', ['regions' => ['FR'], 'on_invalid' => 'null'], null];
        yield 'blank' => ["\u{200B} ", ['regions' => ['FR']], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->apply($value, $options));
    }

    public function testPossibleNumbersArePreferredOnlyWhenNoRegionMakesThemValid(): void
    {
        // Not valid in metropolitan France, but possible: kept only with the "possible" validation
        self::assertSame('+33690123456', $this->apply('0690 12 34 56', ['regions' => ['FR'], 'validation' => 'possible']));
        // A valid reading in another region is preferred to a possible one
        self::assertSame('+590690123456', $this->apply('0690 12 34 56', ['regions' => ['FR', 'GP'], 'validation' => 'possible']));
    }

    public function testObjectFormat(): void
    {
        $number = $this->apply('0612345678', ['regions' => ['FR'], 'format' => 'object']);

        self::assertInstanceOf(PhoneNumber::class, $number);
        self::assertSame(33, $number->getCountryCode());
    }

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, string}>
     */
    public static function provideErrors(): iterable
    {
        yield 'not valid in the region' => ['0690 12 34 56', ['regions' => ['FR']], 'invalid'];
        yield 'not a number' => ['call me', ['regions' => ['FR']], 'unparsable'];
        yield 'national number without region' => ['06 12 34 56 78', [], 'unparsable'];
        yield 'type not accepted' => ['01 23 45 67 89', ['regions' => ['FR'], 'types' => ['mobile']], 'type_not_accepted'];
        yield 'several numbers' => ['0612345678 / 0123456789', ['regions' => ['FR']], 'several_numbers'];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideErrors')]
    public function testErrors(mixed $value, array $options, string $reason): void
    {
        try {
            $this->apply($value, $options);
            self::fail('The transformation was expected to fail.');
        } catch (EtlException $exception) {
            self::assertSame(EtlErrorCode::InvalidFieldValue, $exception->errorCode());
            self::assertSame('phone', $exception->errorParameters()['transformer']);
            self::assertSame($reason, $exception->errorParameters()['reason']);
        }
    }

    public function testInvalidOptions(): void
    {
        foreach ([['regions' => ['XX']], ['types' => ['fax']]] as $options) {
            try {
                (new PhoneTransformer())->optionsSchema()->resolve($options);
                self::fail('The options were expected to be invalid.');
            } catch (InvalidConfigurationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    private function apply(mixed $value, array $options): mixed
    {
        $transformer = new PhoneTransformer();
        $context = new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(), new RowMetadata());

        return $transformer->transform($value, $transformer->optionsSchema()->resolve($options), new FieldMetadata('phone'), $context);
    }
}
