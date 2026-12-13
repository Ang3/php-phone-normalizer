<?php

/*
 * This file is part of package ang3/php-phone-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Phone;

/**
 * Form of the normalized phone number.
 */
enum PhoneFormat: string
{
    /**
     * "+33612345678".
     */
    case E164 = 'e164';

    /**
     * "+33 6 12 34 56 78".
     */
    case International = 'international';

    /**
     * "06 12 34 56 78".
     */
    case National = 'national';

    /**
     * "tel:+33-6-12-34-56-78".
     */
    case Rfc3966 = 'rfc3966';

    /**
     * The region of the number, e.g. "GP".
     */
    case Region = 'region';

    /**
     * The type of the number, e.g. "mobile".
     */
    case Type = 'type';

    /**
     * The PhoneNumber object of libphonenumber.
     */
    case Object = 'object';
}
