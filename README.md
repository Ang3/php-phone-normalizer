PHP ETL — Phone transformer
===========================

A transformer of the [PHP ETL Engine](https://github.com/Ang3/php-etl-engine) parsing, validating and formatting
**phone numbers** with [libphonenumber](https://github.com/giggsey/libphonenumber-for-php-lite) (the numbering plans
maintained by Google), even from dirty values: labels, dots, Unicode spaces, several numbers in one value.

Installation
------------

```bash
composer require ang3/php-etl-phone-transformer
```

Requires PHP >= 8.2.

Usage
-----

```php
use Ang3\Component\ETL\Bridge\Phone\PhoneTransformer;
use Ang3\Component\ETL\Metadata\ComponentMetadata;

$builder->addTransformer(new PhoneTransformer());

// "Tél. : 06.12.34.56.78" → "+33612345678", "0690 12 34 56" → "+590690123456"
new ComponentMetadata('phone', ['regions' => ['FR', 'GP', 'MQ', 'GF', 'RE', 'YT']]);
```

Documentation
-------------

  * 🇬🇧 [English](docs/en/index.md)
  * 🇫🇷 [Français](docs/fr/index.md)
