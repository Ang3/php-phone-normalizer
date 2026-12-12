# Transformer phone

> 🇬🇧 [English version](../en/index.md)

`phone` analyse un numéro de téléphone, le valide selon les plans de numérotation de libphonenumber et le formate.

## Régions

Un numéro au format national (`06 12 34 56 78`) a besoin d'une région. Les `regions` candidates sont essayées dans
l'ordre et la première où le numéro est **valide** l'emporte : avec `["FR", "GP", "MQ", "GF", "RE", "YT"]`,
`0690 12 34 56` — qui n'est pas un numéro métropolitain valide — est lu comme un mobile de Guadeloupe (`+590690123456`).
Les numéros internationaux (`+33…`, `0033…`) n'ont pas besoin de région.

## Options

| Option       | Type         | Défaut                 | Description                                                                                            |
|--------------|--------------|------------------------|--------------------------------------------------------------------------------------------------------|
| `regions`    | list<string> | `[]`                   | Régions candidates (ISO 3166-1 alpha-2), contrôlées avant la première ligne.                           |
| `validation` | string       | `valid`                | `valid` (le numéro existe dans le plan) ou `possible` (longueur plausible ; une lecture valide est préférée). |
| `types`      | list<string> | `[]`                   | Types acceptés : `mobile`, `fixed_line`, `voip`, `toll_free`, `premium_rate`, `shared_cost`… (tous par défaut). |
| `format`     | string       | `e164`                 | `e164`, `international`, `national`, `rfc3966`, `region`, `type` ou `object` (un `PhoneNumber`).       |
| `multiple`   | string       | `error`                | Plusieurs numéros dans une valeur : `error`, `first` ou `list`.                                        |
| `separators` | list<string> | `["/", ";", ",", "\|"]` | Séparateurs de plusieurs numéros.                                                                    |
| `on_invalid` | string       | `error`                | `error`, `null` ou `pass` (la valeur nettoyée).                                                        |

| `format`        | Exemple                  |
|-----------------|--------------------------|
| `e164`          | `+33612345678`           |
| `international` | `+33 6 12 34 56 78`      |
| `national`      | `06 12 34 56 78`         |
| `rfc3966`       | `tel:+33-6-12-34-56-78`  |
| `region`        | `FR`                     |
| `type`          | `mobile`                 |

## Données sales

Les espaces Unicode, caractères invisibles et tirets typographiques sont normalisés, et les libellés sont retirés
(`Tél. :`, `Mobile`, `Port.`, `GSM`, `Fax`…). Une valeur nulle ou vide donne null.

## Erreurs

`invalid_field_value`, avec les paramètres `transformer`, `expected`, `regions` et `reason` :

| `reason`            | Signification                                                                  |
|---------------------|--------------------------------------------------------------------------------|
| `unparsable`        | Pas un numéro de téléphone, ou un numéro national sans région.                 |
| `invalid`           | Valide dans aucune des régions candidates.                                     |
| `type_not_accepted` | Valide, mais d'un type absent de `types`.                                      |
| `several_numbers`   | Plusieurs numéros avec `multiple: error`.                                      |
