# Phone transformer

> 🇫🇷 [Version française](../fr/index.md)

`phone` parses a phone number, validates it against the numbering plans of libphonenumber and formats it.

## Regions

A number in national format (`06 12 34 56 78`) needs a region. The candidate `regions` are tried in order and the first
region where the number is **valid** wins: with `["FR", "GP", "MQ", "GF", "RE", "YT"]`, `0690 12 34 56` — not a valid
metropolitan number — is read as a Guadeloupe mobile (`+590690123456`). International numbers (`+33…`, `0033…`) need no
region.

## Options

| Option       | Type         | Default                | Description                                                                                          |
|--------------|--------------|------------------------|------------------------------------------------------------------------------------------------------|
| `regions`    | list<string> | `[]`                   | Candidate regions (ISO 3166-1 alpha-2), checked before the first row.                                |
| `validation` | string       | `valid`                | `valid` (the number exists in the plan) or `possible` (plausible length; a valid reading is preferred). |
| `types`      | list<string> | `[]`                   | Accepted types: `mobile`, `fixed_line`, `voip`, `toll_free`, `premium_rate`, `shared_cost`… (all by default). |
| `format`     | string       | `e164`                 | `e164`, `international`, `national`, `rfc3966`, `region`, `type` or `object` (a `PhoneNumber`).      |
| `multiple`   | string       | `error`                | Several numbers in a value: `error`, `first` or `list`.                                              |
| `separators` | list<string> | `["/", ";", ",", "\|"]` | Separators of several numbers.                                                                     |
| `on_invalid` | string       | `error`                | `error`, `null` or `pass` (the cleaned value).                                                       |

| `format`        | Example                  |
|-----------------|--------------------------|
| `e164`          | `+33612345678`           |
| `international` | `+33 6 12 34 56 78`      |
| `national`      | `06 12 34 56 78`         |
| `rfc3966`       | `tel:+33-6-12-34-56-78`  |
| `region`        | `FR`                     |
| `type`          | `mobile`                 |

## Dirty values

Unicode spaces, invisible characters and typographic dashes are normalized, and labels are removed (`Tél. :`,
`Mobile`, `Port.`, `GSM`, `Fax`…). Null and empty values are returned as null.

## Errors

`invalid_field_value`, with the `transformer`, `expected`, `regions` and `reason` parameters:

| `reason`            | Meaning                                                                       |
|---------------------|-------------------------------------------------------------------------------|
| `unparsable`        | Not a phone number, or a national number without region.                      |
| `invalid`           | Not valid in any candidate region.                                            |
| `type_not_accepted` | Valid, but of a type not in `types`.                                          |
| `several_numbers`   | Several numbers with `multiple: error`.                                       |
