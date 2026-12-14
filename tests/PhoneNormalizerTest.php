<?php

/*
 * This file is part of package ang3/php-phone-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Phone\Tests;

use Ang3\Component\Normalizer\Exception\InvalidParameterException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Multiple;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Phone\PhoneFormat;
use Ang3\Component\Normalizer\Phone\PhoneNormalizer;
use Ang3\Component\Normalizer\Phone\PhoneType;
use Ang3\Component\Normalizer\Phone\PhoneValidation;
use libphonenumber\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneNormalizerTest extends TestCase
{
    private const FRANCE = ['FR', 'GP', 'MQ', 'GF', 'RE', 'YT'];

    /**
     * @return iterable<string, array{\Closure(): PhoneNormalizer, mixed, mixed}>
     */
    public static function provideValues(): iterable
    {
        $fr = static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR']);
        $france = static fn (): PhoneNormalizer => new PhoneNormalizer(regions: self::FRANCE);

        yield 'national number' => [$fr, '06 12 34 56 78', '+33612345678'];
        yield 'dots and labels (libphonenumber)' => [$fr, 'Tél. : 06.12.34.56.78', '+33612345678'];
        yield 'unicode spaces and typographic dash' => [$fr, "06\u{00A0}12\u{2013}34 56\u{202F}78", '+33612345678'];
        yield 'international number without region' => [static fn (): PhoneNormalizer => new PhoneNormalizer(), '+33 6 12 34 56 78', '+33612345678'];
        yield 'international prefix' => [$fr, '0033 6 12 34 56 78', '+33612345678'];
        yield 'overseas mobile found in the candidate regions' => [$france, '0690 12 34 56', '+590690123456'];
        yield 'Reunion landline' => [$france, '0262 12 34 56', '+262262123456'];
        yield 'integer value' => [$fr, 612345678, '+33612345678'];
        yield 'blank' => [$fr, "\u{200B} ", null];
        yield 'null' => [$fr, null, null];
        yield 'international format' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR'], format: PhoneFormat::International), '0612345678', '+33 6 12 34 56 78'];
        yield 'national format' => [static fn (): PhoneNormalizer => new PhoneNormalizer(format: PhoneFormat::National), '+33612345678', '06 12 34 56 78'];
        yield 'rfc3966 format' => [static fn (): PhoneNormalizer => new PhoneNormalizer(format: PhoneFormat::Rfc3966), '+33612345678', 'tel:+33-6-12-34-56-78'];
        yield 'region of the number' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: self::FRANCE, format: PhoneFormat::Region), '0690 12 34 56', 'GP'];
        yield 'type of the number' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR'], format: PhoneFormat::Type), '0612345678', 'mobile'];
        yield 'first of several' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR'], multiple: Multiple::First), '06 12 34 56 78 / 01 23 45 67 89', '+33612345678'];
        yield 'list of several' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR'], multiple: Multiple::List), 'Port: 06 12 34 56 78 ; Fixe: 01 23 45 67 89', ['+33612345678', '+33123456789']];
        yield 'accepted type' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR'], types: [PhoneType::Mobile]), '0612345678', '+33612345678'];
        yield 'invalid to null' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR'], onInvalid: OnInvalid::Null), '12', null];
        yield 'possible only' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR'], validation: PhoneValidation::Possible), '0690 12 34 56', '+33690123456'];
        yield 'valid reading preferred to a possible one' => [static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR', 'GP'], validation: PhoneValidation::Possible), '0690 12 34 56', '+590690123456'];
    }

    /**
     * @param \Closure(): PhoneNormalizer $normalizer
     */
    #[DataProvider('provideValues')]
    public function testValues(\Closure $normalizer, mixed $value, mixed $expected): void
    {
        self::assertSame($expected, $normalizer()->normalize($value));
    }

    public function testObjectFormat(): void
    {
        $number = (new PhoneNormalizer(regions: ['FR'], format: PhoneFormat::Object))->normalize('0612345678');

        self::assertInstanceOf(PhoneNumber::class, $number);
        self::assertSame(33, $number->getCountryCode());
    }

    /**
     * @return iterable<string, array{PhoneNormalizer, mixed, string}>
     */
    public static function provideErrors(): iterable
    {
        yield 'not valid in the region' => [new PhoneNormalizer(regions: ['FR']), '0690 12 34 56', 'invalid'];
        yield 'not a number' => [new PhoneNormalizer(regions: ['FR']), 'call me', 'unparsable'];
        yield 'national number without region' => [new PhoneNormalizer(), '06 12 34 56 78', 'unparsable'];
        yield 'type not accepted' => [new PhoneNormalizer(regions: ['FR'], types: [PhoneType::Mobile]), '01 23 45 67 89', 'type_not_accepted'];
        yield 'several numbers' => [new PhoneNormalizer(regions: ['FR']), '0612345678 / 0123456789', 'several_numbers'];
    }

    #[DataProvider('provideErrors')]
    public function testErrors(PhoneNormalizer $normalizer, mixed $value, string $reason): void
    {
        try {
            $normalizer->normalize($value);
            self::fail('The normalization was expected to fail.');
        } catch (NormalizationException $exception) {
            self::assertSame('invalid_phone_number', $exception->errorCode());
            self::assertSame(PhoneNormalizer::class, $exception->normalizer());
            self::assertSame($reason, $exception->reason());
        }
    }

    public function testFindingsOfTheReview(): void
    {
        // A merely possible reading never bypasses the accepted types, nor replaces a valid reading of another type
        foreach ([
            [new PhoneNormalizer(regions: ['FR'], types: [PhoneType::FixedLine], validation: PhoneValidation::Possible), '07 00 00 00 00', 'invalid'],
            [new PhoneNormalizer(regions: ['FR', 'GP'], types: [PhoneType::Mobile], validation: PhoneValidation::Possible), '0590 12 34 56', 'type_not_accepted'],
        ] as [$normalizer, $value, $reason]) {
            try {
                $normalizer->normalize($value);
                self::fail(sprintf('"%s" was expected to be rejected.', $value));
            } catch (NormalizationException $exception) {
                self::assertSame($reason, $exception->reason(), $value);
            }
        }

        $normalizer = new PhoneNormalizer(regions: ['FR']);

        // A badly encoded value, and a number written with slashes
        self::assertSame('+33612345678', $normalizer->normalize("T\xE9l. : 06 12 34 56 78"));
        self::assertSame('+33612345678', $normalizer->normalize('06/12/34/56/78'));

        // A list keeps its valid numbers whatever happens to the invalid ones
        self::assertSame(['+33612345678'], (new PhoneNormalizer(regions: ['FR'], multiple: Multiple::List, onInvalid: OnInvalid::Null))->normalize('06 12 34 56 78 / 12'));
        self::assertSame(['+33612345678', '12'], (new PhoneNormalizer(regions: ['FR'], multiple: Multiple::List, onInvalid: OnInvalid::Pass))->normalize('06 12 34 56 78 / 12'));
        self::assertSame(['+33612345678'], (new PhoneNormalizer(regions: ['FR'], multiple: Multiple::List))->normalize('06 12 34 56 78'));

        // The region of a possible number of a shared calling code, and the North American type
        self::assertSame('US', (new PhoneNormalizer(regions: ['US'], validation: PhoneValidation::Possible, format: PhoneFormat::Region))->normalize('(555) 123 4567'));
        self::assertSame('+12025550143', (new PhoneNormalizer(regions: ['US'], types: [PhoneType::FixedLineOrMobile]))->normalize('(202) 555 0143'));

        try {
            (new PhoneNormalizer(regions: ['fr']))->normalize('call me');
            self::fail('An exception was expected.');
        } catch (NormalizationException $exception) {
            self::assertSame('FR', $exception->details()['regions']);
        }
    }

    public function testInvalidParameters(): void
    {
        foreach ([
            'regions[1]' => static fn (): PhoneNormalizer => new PhoneNormalizer(regions: ['FR', 'XX']),
            'types[0]' => static fn (): PhoneNormalizer => new PhoneNormalizer(types: ['fax']),
        ] as $path => $create) {
            try {
                $create();
                self::fail('The parameters were expected to be invalid.');
            } catch (InvalidParameterException $exception) {
                self::assertSame($path, $exception->path());
            }
        }
    }
}
