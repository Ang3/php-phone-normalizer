PHP Phone Normalizer
====================

A [normalizer](https://github.com/Ang3/php-normalizer) of **phone numbers** built on
[libphonenumber](https://github.com/giggsey/libphonenumber-for-php-lite) (the numbering plans maintained by Google). It
delegates the parsing, the validation and the formatting to libphonenumber, and adds what dirty data needs: candidate
regions, several numbers per value, typographic punctuation.

Installation
------------

```bash
composer require ang3/php-phone-normalizer
```

Requires PHP >= 8.2.

Usage
-----

```php
use Ang3\Component\Normalizer\Phone\PhoneNormalizer;

$phone = new PhoneNormalizer(regions: ['FR', 'GP', 'MQ', 'GF', 'RE', 'YT']);
$phone->normalize('Tél. : 06.12.34.56.78'); // "+33612345678"
$phone->normalize('0690 12 34 56');         // "+590690123456" (Guadeloupe)
```

In a pipeline of the [PHP ETL Engine](https://github.com/Ang3/php-etl-engine), register it with
`ang3/php-etl-normalizer-transformer`: `NormalizerTransformers::register($builder, ['phone' => PhoneNormalizer::class])`.

Documentation
-------------

  * 🇬🇧 [English](docs/en/index.md)
  * 🇫🇷 [Français](docs/fr/index.md)
