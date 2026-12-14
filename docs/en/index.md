# Phone normalizer

> 🇫🇷 [Version française](../fr/index.md)

`PhoneNormalizer` parses a phone number, validates it against the numbering plans of libphonenumber and formats it.

## What it adds to libphonenumber

libphonenumber already reads labels (`Tél. :`, `Mobile`), dots, dashes, parentheses and `+33 (0)6…`. The normalizer adds:

- **candidate regions**, tried in order: the first region where the number is **valid** wins. With
  `['FR', 'GP', 'MQ', 'GF', 'RE', 'YT']`, `0690 12 34 56` — not a valid metropolitan number — is read as a mobile of
  Guadeloupe (`+590690123456`). International numbers (`+33…`, `0033…`) need no region;
- **several numbers** in a value (`06 12 34 56 78 / 01 23 45 67 89`); the whole value is read first, so that
  `06/12/34/56/78` stays one number;
- **typographic punctuation and Unicode spaces** (`06 12–34 56 78`), which libphonenumber rejects, and values badly
  encoded (read as Windows-1252);
- the **accepted types**, and what to do with an invalid number.

## Parameters

| Parameter     | Type              | Default                 | Description                                                                                  |
|---------------|-------------------|-------------------------|----------------------------------------------------------------------------------------------|
| `$regions`    | `list<string>`    | `[]`                    | Candidate regions (ISO 3166-1 alpha-2), checked by the constructor.                          |
| `$validation` | `PhoneValidation` | `Valid`                 | `Valid` (the number exists in the plan) or `Possible` (plausible length; a valid reading is preferred). |
| `$types`      | `list<PhoneType>` | `[]`                   | Accepted types (`PhoneType`): `Mobile`, `FixedLine`, `FixedLineOrMobile` (plans not telling them apart, e.g. North America), `Voip`, `TollFree`, `PremiumRate`, `SharedCost`… (all when empty). |
| `$format`     | `PhoneFormat`     | `E164`                  | See below.                                                                                   |
| `$multiple`   | `Multiple`        | `Error`                 | Several numbers in a value: `Error`, `First` or `List` (always a list; `$onInvalid` applies to each number: an invalid one is an error, removed or kept as cleaned). |
| `$separators` | `list<string>`    | `['/', ';', ',', '\|']` | Separators of several numbers.                                                               |
| `$onInvalid`  | `OnInvalid`       | `Error`                 | `Error`, `Null` or `Pass` (the cleaned value).                                               |

| `$format` (`PhoneFormat`)       | Example                  |
|---------------------------------|--------------------------|
| `E164` (`e164`)                 | `+33612345678`           |
| `International` (`international`) | `+33 6 12 34 56 78`    |
| `National` (`national`)         | `06 12 34 56 78`         |
| `Rfc3966` (`rfc3966`)           | `tel:+33-6-12-34-56-78`  |
| `Region` (`region`)             | `GP`                     |
| `Type` (`type`)                 | `mobile`                 |
| `Object` (`object`)             | the `PhoneNumber`        |

## Errors

`invalid_phone_number`, with the `expected`, `regions` and `reason` details:

| `reason`            | Meaning                                                                       |
|---------------------|-------------------------------------------------------------------------------|
| `unparsable`        | Not a phone number, or a national number without region.                      |
| `invalid`           | Valid in no candidate region.                                                 |
| `type_not_accepted` | Valid, but of a type not in `$types`.                                         |
| `several_numbers`   | Several numbers with `Multiple::Error`.                                       |
