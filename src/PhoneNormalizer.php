<?php

/*
 * This file is part of package ang3/php-phone-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Phone;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Multiple;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Normalizes phone numbers with libphonenumber, which parses, validates and formats them (labels such as "Tél. :",
 * separators and parentheses included). This normalizer only adds what libphonenumber does not do with dirty data:
 *
 * - candidate regions, tried in order: the first region where the number is valid wins, e.g. ["FR", "GP", "MQ", "RE"]
 *   reads "0690 12 34 56" as a mobile of Guadeloupe, which is not a valid metropolitan number;
 * - several numbers in a value ("06 12 34 56 78 / 01 23 45 67 89");
 * - typographic punctuation and Unicode spaces ("06 12–34 56 78");
 * - the accepted types, and what to do with an invalid number.
 *
 * Errors: "invalid_phone_number", with the reason: "unparsable" (not a number, or a national number without region),
 * "invalid" (valid in no candidate region), "type_not_accepted" or "several_numbers".
 */
final class PhoneNormalizer extends AbstractNormalizer
{
    /**
     * @var array<string, PhoneNumberType>
     */
    public const TYPES = [
        'fixed_line' => PhoneNumberType::FIXED_LINE,
        'mobile' => PhoneNumberType::MOBILE,
        'toll_free' => PhoneNumberType::TOLL_FREE,
        'premium_rate' => PhoneNumberType::PREMIUM_RATE,
        'shared_cost' => PhoneNumberType::SHARED_COST,
        'voip' => PhoneNumberType::VOIP,
        'personal_number' => PhoneNumberType::PERSONAL_NUMBER,
        'pager' => PhoneNumberType::PAGER,
        'uan' => PhoneNumberType::UAN,
        'voicemail' => PhoneNumberType::VOICEMAIL,
        // A number whose plan does not tell fixed lines from mobiles (e.g. North America)
        'fixed_line_or_mobile' => PhoneNumberType::FIXED_LINE_OR_MOBILE,
    ];

    private readonly PhoneNumberUtil $util;

    /**
     * @var list<string>
     */
    private readonly array $candidateRegions;

    /**
     * @var list<PhoneNumberType>
     */
    private readonly array $acceptedTypes;

    private readonly string $separatorPattern;

    /**
     * @param list<string> $regions    candidate regions (ISO 3166-1 alpha-2 codes) of the national numbers
     * @param list<string> $types      accepted types (see self::TYPES; all when empty)
     * @param list<string> $separators separators of several numbers in a value
     */
    public function __construct(
        private readonly array $regions = [],
        private readonly PhoneValidation $validation = PhoneValidation::Valid,
        private readonly array $types = [],
        private readonly PhoneFormat $format = PhoneFormat::E164,
        private readonly Multiple $multiple = Multiple::Error,
        private readonly array $separators = ['/', ';', ',', '|'],
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
        self::assertStringList('regions', $regions);
        self::assertStringList('types', $types);
        self::assertStringList('separators', $separators);

        $this->util = PhoneNumberUtil::getInstance();
        $supported = $this->util->getSupportedRegions();
        $candidates = [];

        foreach ($regions as $index => $region) {
            $region = strtoupper($region);
            self::check(\in_array($region, $supported, true), 'regions', sprintf('The region "%s" is unknown.', $region), sprintf('regions[%d]', $index));
            $candidates[] = $region;
        }

        $acceptedTypes = [];

        foreach ($types as $index => $type) {
            self::check(isset(self::TYPES[$type]), 'types', sprintf('The type must be one of "%s".', implode('", "', array_keys(self::TYPES))), sprintf('types[%d]', $index));
            $acceptedTypes[] = self::TYPES[$type];
        }

        $separators = array_filter($separators, static fn (string $separator): bool => '' !== $separator);
        $this->candidateRegions = [] === $candidates ? [PhoneNumberUtil::UNKNOWN_REGION] : $candidates;
        $this->acceptedTypes = $acceptedTypes;
        $this->separatorPattern = [] === $separators ? '' : '/'.implode('|', array_map(static fn (string $separator): string => preg_quote($separator, '/'), $separators)).'/u';
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value);

        // A value badly encoded (e.g. Windows-1252) is read, not rejected
        if (!StringHelper::isUtf8($string)) {
            $string = StringHelper::convertToUtf8($string, 'Windows-1252') ?? StringHelper::stripInvalidUtf8($string);
        }

        $string = trim(StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($string)));

        if ('' === $string) {
            return null;
        }

        // The whole value first: "06/12/34/56/78" is one number, written with the separators of several ones
        [$number, , $region] = $this->parse($string);

        if (null !== $number) {
            $formatted = $this->format($number, $region);

            return Multiple::List === $this->multiple ? [$formatted] : $formatted;
        }

        $parts = '' === $this->separatorPattern ? [$string] : (preg_split($this->separatorPattern, $string) ?: [$string]);
        $parts = array_values(array_filter(array_map('trim', $parts), static fn (string $part): bool => '' !== $part));

        if ([] === $parts) {
            return null;
        }

        if (\count($parts) > 1 && Multiple::Error === $this->multiple) {
            return $this->reject($value, $string, 'several_numbers');
        }

        if (Multiple::List !== $this->multiple) {
            [$number, $reason, $region] = $this->parse($parts[0]);

            return null === $number ? $this->reject($value, $parts[0], $reason) : $this->format($number, $region);
        }

        // A list: the invalid numbers follow $onInvalid one by one (error, removed, or kept as cleaned)
        $numbers = [];

        foreach ($parts as $part) {
            [$number, $reason, $region] = $this->parse($part);

            if (null !== $number) {
                $numbers[] = $this->format($number, $region);

                continue;
            }

            $rejected = $this->reject($value, $part, $reason);

            if (null !== $rejected) {
                $numbers[] = $rejected;
            }
        }

        return [] === $numbers ? null : $numbers;
    }

    /**
     * @return array{PhoneNumber|null, string, string|null} the number, the reason why it was rejected, and the candidate
     *                                                      region it was read with
     */
    private function parse(string $value): array
    {
        $possible = null;
        $parsed = false;
        $typeRejected = false;

        foreach ($this->candidateRegions as $region) {
            try {
                $number = $this->util->parse($value, $region);
            } catch (NumberParseException) {
                continue;
            }

            $parsed = true;

            if ($this->util->isValidNumber($number)) {
                if ($this->hasAcceptedType($number)) {
                    return [$number, '', $region];
                }

                $typeRejected = true;

                continue;
            }

            if (PhoneValidation::Possible === $this->validation && null === $possible && $this->util->isPossibleNumber($number) && $this->hasAcceptedType($number)) {
                $possible = [$number, '', $region];
            }
        }

        // A valid reading of a type not accepted is never replaced by a merely possible one
        if (null !== $possible && !$typeRejected) {
            return $possible;
        }

        return [null, match (true) {
            $typeRejected => 'type_not_accepted',
            $parsed => 'invalid',
            default => 'unparsable',
        }, null];
    }

    private function hasAcceptedType(PhoneNumber $number): bool
    {
        if ([] === $this->acceptedTypes) {
            return true;
        }

        $type = $this->util->getNumberType($number);

        if (PhoneNumberType::FIXED_LINE_OR_MOBILE === $type) {
            foreach ([PhoneNumberType::FIXED_LINE_OR_MOBILE, PhoneNumberType::FIXED_LINE, PhoneNumberType::MOBILE] as $accepted) {
                if (\in_array($accepted, $this->acceptedTypes, true)) {
                    return true;
                }
            }

            return false;
        }

        return \in_array($type, $this->acceptedTypes, true);
    }

    private function format(PhoneNumber $number, ?string $region): mixed
    {
        return match ($this->format) {
            PhoneFormat::Object => $number,
            // A possible number of a calling code shared by several regions (+1, +590...) has no region of its own
            PhoneFormat::Region => $this->util->getRegionCodeForNumber($number) ?? (PhoneNumberUtil::UNKNOWN_REGION === $region ? null : $region),
            PhoneFormat::Type => strtolower($this->util->getNumberType($number)->name),
            PhoneFormat::International => $this->util->format($number, PhoneNumberFormat::INTERNATIONAL),
            PhoneFormat::National => $this->util->format($number, PhoneNumberFormat::NATIONAL),
            PhoneFormat::Rfc3966 => $this->util->format($number, PhoneNumberFormat::RFC3966),
            PhoneFormat::E164 => $this->util->format($number, PhoneNumberFormat::E164),
        };
    }

    private function reject(mixed $value, string $cleaned, string $reason): mixed
    {
        return match ($this->onInvalid) {
            OnInvalid::Null => null,
            OnInvalid::Pass => $cleaned,
            OnInvalid::Error => throw $this->invalid($value, 'invalid_phone_number', sprintf('The value is not a valid phone number (%s).', $reason), ['expected' => 'a phone number', 'reason' => $reason, 'regions' => implode(', ', array_diff($this->candidateRegions, [PhoneNumberUtil::UNKNOWN_REGION]))]),
        };
    }
}
