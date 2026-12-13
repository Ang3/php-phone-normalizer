PHP Phone Normalizer
====================

[![CI](https://github.com/Ang3/php-phone-normalizer/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Ang3/php-phone-normalizer/actions/workflows/ci.yml)
[![PHP Version Require](https://poser.pugx.org/ang3/php-phone-normalizer/require/php)](https://packagist.org/packages/ang3/php-phone-normalizer)
[![Latest Stable Version](https://poser.pugx.org/ang3/php-phone-normalizer/v/stable)](https://packagist.org/packages/ang3/php-phone-normalizer)
[![Latest Unstable Version](https://poser.pugx.org/ang3/php-phone-normalizer/v/unstable)](https://packagist.org/packages/ang3/php-phone-normalizer)
[![Total Downloads](https://poser.pugx.org/ang3/php-phone-normalizer/downloads)](https://packagist.org/packages/ang3/php-phone-normalizer)
[![License](https://poser.pugx.org/ang3/php-phone-normalizer/license)](https://packagist.org/packages/ang3/php-phone-normalizer)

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
