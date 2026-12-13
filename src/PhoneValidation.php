<?php

/*
 * This file is part of package ang3/php-phone-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Phone;

/**
 * Level of validation of the phone numbers.
 */
enum PhoneValidation: string
{
    /**
     * The number exists in the numbering plan of its region.
     */
    case Valid = 'valid';

    /**
     * The length of the number is plausible; a valid reading in another candidate region is always preferred.
     */
    case Possible = 'possible';
}
