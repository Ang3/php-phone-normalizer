<?php

/*
 * This file is part of package ang3/php-etl-phone-transformer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Bridge\Phone;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Text\StringHelper;
use Ang3\Component\ETL\Transformer\TransformerTrait;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Parses, validates and formats phone numbers with libphonenumber.
 *
 * A number written in national format ("06 12 34 56 78") is read with the candidate "regions", tried in order: the first
 * region where the number is valid wins — e.g. ["FR", "GP", "MQ", "RE"] reads "0690 12 34 56" as a Guadeloupe mobile,
 * which is not a valid metropolitan number. International numbers ("+33...", "0033...") need no region.
 *
 * - "regions": candidate regions (ISO 3166-1 alpha-2 codes);
 * - "validation": "valid" (default: the number exists in the numbering plan) or "possible" (its length is plausible; a
 *   valid reading in another region is always preferred);
 * - "types": accepted types ("mobile", "fixed_line", "voip", "toll_free"...; all by default);
 * - "format": "e164" (default, "+33612345678"), "international", "national", "rfc3966", "region" (the region code of the
 *   number), "type" or "object" (the libphonenumber PhoneNumber);
 * - "multiple": several numbers in a value ("0612345678 / 0102030405"): "error" (default), "first" or "list";
 *   "separators" lists the accepted separators;
 * - "on_invalid": "error" (default), "null" or "pass" (the cleaned value).
 *
 * Dirty values are cleaned first: Unicode spaces, invisible characters, typographic dashes, labels ("Tel:", "Mobile").
 * Null and empty values are returned as null.
 */
final class PhoneTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'phone';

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
    ];

    private const LABEL_PATTERN = '/^\s*(?:t[ée]l[ée]?(?:phone)?|phone|mobile|portable|port|gsm|fax|cell)\s*[:.\-]?\s*/iu';

    private PhoneNumberUtil $util;

    public function __construct(?PhoneNumberUtil $util = null)
    {
        $this->util = $util ?? PhoneNumberUtil::getInstance();
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        $regions = $this->util->getSupportedRegions();

        return new OptionsSchema(
            new OptionDefinition('regions', OptionType::List, default: [], itemType: OptionType::String, validator: static function (mixed $value) use ($regions): ?string {
                foreach (\is_array($value) ? $value : [] as $region) {
                    if (!\is_string($region) || !\in_array(strtoupper($region), $regions, true)) {
                        return sprintf('Unknown region "%s".', \is_string($region) ? $region : get_debug_type($region));
                    }
                }

                return null;
            }),
            new OptionDefinition('validation', OptionType::String, default: 'valid', allowedValues: ['valid', 'possible']),
            new OptionDefinition('types', OptionType::List, default: [], itemType: OptionType::String, validator: static fn (mixed $value): ?string => [] === array_diff(array_filter(\is_array($value) ? $value : [], 'is_string'), array_keys(self::TYPES))
                ? null
                : sprintf('The types must be among "%s".', implode('", "', array_keys(self::TYPES)))),
            new OptionDefinition('format', OptionType::String, default: 'e164', allowedValues: ['e164', 'international', 'national', 'rfc3966', 'region', 'type', 'object']),
            new OptionDefinition('multiple', OptionType::String, default: 'error', allowedValues: ['error', 'first', 'list']),
            new OptionDefinition('separators', OptionType::List, default: ['/', ';', ',', '|'], itemType: OptionType::String),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = trim(StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($this->stringify($value, $field))));

        if ('' === $string) {
            return null;
        }

        $parts = $this->split($string, self::stringListOption($options, 'separators'));

        if ([] === $parts) {
            return null;
        }

        $multiple = self::stringOption($options, 'multiple');

        if (\count($parts) > 1 && 'error' === $multiple) {
            return $this->reject($field, $value, $string, $options, 'several_numbers');
        }

        if ('first' === $multiple) {
            $parts = [$parts[0]];
        }

        $numbers = [];

        foreach ($parts as $part) {
            [$number, $reason] = $this->parse($part, $options);

            if (null === $number) {
                return $this->reject($field, $value, $part, $options, $reason);
            }

            $numbers[] = $this->format($number, self::stringOption($options, 'format'));
        }

        return 'list' === $multiple ? $numbers : $numbers[0];
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array{PhoneNumber|null, string} the number, or null and the reason why it was rejected
     */
    private function parse(string $value, array $options): array
    {
        $regions = array_map('strtoupper', self::stringListOption($options, 'regions'));
        $types = array_map(static fn (string $type): PhoneNumberType => self::TYPES[$type], self::stringListOption($options, 'types'));
        $acceptPossible = 'possible' === self::stringOption($options, 'validation');
        $possible = null;
        $parsed = false;
        $typeRejected = false;

        foreach ([] === $regions ? [PhoneNumberUtil::UNKNOWN_REGION] : $regions as $region) {
            try {
                $number = $this->util->parse($value, $region);
            } catch (NumberParseException) {
                continue;
            }

            $parsed = true;

            if ($this->util->isValidNumber($number)) {
                if ($this->hasAcceptedType($number, $types)) {
                    return [$number, ''];
                }

                $typeRejected = true;

                continue;
            }

            if ($acceptPossible && null === $possible && $this->util->isPossibleNumber($number)) {
                $possible = $number;
            }
        }

        if (null !== $possible) {
            return [$possible, ''];
        }

        return [null, match (true) {
            $typeRejected => 'type_not_accepted',
            $parsed => 'invalid',
            default => 'unparsable',
        }];
    }

    /**
     * @param list<PhoneNumberType> $types
     */
    private function hasAcceptedType(PhoneNumber $number, array $types): bool
    {
        if ([] === $types) {
            return true;
        }

        $type = $this->util->getNumberType($number);

        if (PhoneNumberType::FIXED_LINE_OR_MOBILE === $type) {
            return \in_array(PhoneNumberType::FIXED_LINE, $types, true) || \in_array(PhoneNumberType::MOBILE, $types, true);
        }

        return \in_array($type, $types, true);
    }

    private function format(PhoneNumber $number, string $format): mixed
    {
        return match ($format) {
            'object' => $number,
            'region' => $this->util->getRegionCodeForNumber($number),
            'type' => strtolower($this->util->getNumberType($number)->name),
            'international' => $this->util->format($number, PhoneNumberFormat::INTERNATIONAL),
            'national' => $this->util->format($number, PhoneNumberFormat::NATIONAL),
            'rfc3966' => $this->util->format($number, PhoneNumberFormat::RFC3966),
            default => $this->util->format($number, PhoneNumberFormat::E164),
        };
    }

    /**
     * @param list<string> $separators
     *
     * @return list<string>
     */
    private function split(string $value, array $separators): array
    {
        $separators = array_values(array_filter($separators, static fn (string $separator): bool => '' !== $separator));
        $parts = [] === $separators ? [$value] : (preg_split('/(?:'.implode('|', array_map(static fn (string $separator): string => preg_quote($separator, '/'), $separators)).')/u', $value) ?: [$value]);
        $parts = array_map(static fn (string $part): string => trim(preg_replace(self::LABEL_PATTERN, '', $part) ?? $part), $parts);

        return array_values(array_filter($parts, static fn (string $part): bool => '' !== $part));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function reject(FieldMetadata $field, mixed $value, string $cleaned, array $options, string $reason): mixed
    {
        return match (self::stringOption($options, 'on_invalid')) {
            'null' => null,
            'pass' => $cleaned,
            default => throw $this->invalid($field, $value, EtlErrorCode::InvalidFieldValue, sprintf('The value of field "%s" is not a valid phone number (%s).', $field->reference, $reason), ['expected' => 'a phone number', 'reason' => $reason, 'regions' => implode(', ', self::stringListOption($options, 'regions'))]),
        };
    }
}
