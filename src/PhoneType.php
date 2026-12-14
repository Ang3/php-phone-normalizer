<?php

/*
 * This file is part of package ang3/php-phone-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Phone;

use libphonenumber\PhoneNumberType;

/**
 * Type of a phone number, as libphonenumber tells it.
 */
enum PhoneType: string
{
    case FixedLine = 'fixed_line';
    case Mobile = 'mobile';

    /**
     * A number whose numbering plan does not tell fixed lines from mobiles (e.g. North America).
     */
    case FixedLineOrMobile = 'fixed_line_or_mobile';
    case TollFree = 'toll_free';
    case PremiumRate = 'premium_rate';
    case SharedCost = 'shared_cost';
    case Voip = 'voip';
    case PersonalNumber = 'personal_number';
    case Pager = 'pager';
    case Uan = 'uan';
    case Voicemail = 'voicemail';

    public function toLibphonenumber(): PhoneNumberType
    {
        return match ($this) {
            self::FixedLine => PhoneNumberType::FIXED_LINE,
            self::Mobile => PhoneNumberType::MOBILE,
            self::FixedLineOrMobile => PhoneNumberType::FIXED_LINE_OR_MOBILE,
            self::TollFree => PhoneNumberType::TOLL_FREE,
            self::PremiumRate => PhoneNumberType::PREMIUM_RATE,
            self::SharedCost => PhoneNumberType::SHARED_COST,
            self::Voip => PhoneNumberType::VOIP,
            self::PersonalNumber => PhoneNumberType::PERSONAL_NUMBER,
            self::Pager => PhoneNumberType::PAGER,
            self::Uan => PhoneNumberType::UAN,
            self::Voicemail => PhoneNumberType::VOICEMAIL,
        };
    }
}
