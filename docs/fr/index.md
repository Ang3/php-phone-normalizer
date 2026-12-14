# Normaliseur de téléphone

> 🇬🇧 [English version](../en/index.md)

`PhoneNormalizer` analyse un numéro de téléphone, le valide selon les plans de numérotation de libphonenumber et le
formate.

## Ce qu'il ajoute à libphonenumber

libphonenumber lit déjà les libellés (`Tél. :`, `Mobile`), les points, les tirets, les parenthèses et `+33 (0)6…`. Le
normaliseur ajoute :

- des **régions candidates**, essayées dans l'ordre : la première où le numéro est **valide** l'emporte. Avec
  `['FR', 'GP', 'MQ', 'GF', 'RE', 'YT']`, `0690 12 34 56` — qui n'est pas un numéro métropolitain valide — est lu comme un
  mobile de Guadeloupe (`+590690123456`). Les numéros internationaux (`+33…`, `0033…`) n'ont pas besoin de région ;
- **plusieurs numéros** dans une valeur (`06 12 34 56 78 / 01 23 45 67 89`) ; la valeur entière est lue d'abord, pour
  que `06/12/34/56/78` reste un seul numéro ;
- la **ponctuation typographique et les espaces Unicode** (`06 12–34 56 78`), que libphonenumber rejette, et les valeurs
  mal encodées (lues en Windows-1252) ;
- les **types acceptés**, et le sort d'un numéro invalide.

## Paramètres

| Paramètre     | Type              | Défaut                  | Description                                                                                         |
|---------------|-------------------|-------------------------|-----------------------------------------------------------------------------------------------------|
| `$regions`    | `list<string>`    | `[]`                    | Régions candidates (ISO 3166-1 alpha-2), contrôlées par le constructeur.                            |
| `$validation` | `PhoneValidation` | `Valid`                 | `Valid` (le numéro existe dans le plan) ou `Possible` (longueur plausible ; une lecture valide est préférée). |
| `$types`      | `list<PhoneType>` | `[]`                   | Types acceptés (`PhoneType`) : `Mobile`, `FixedLine`, `FixedLineOrMobile` (plans qui ne les distinguent pas, comme en Amérique du Nord), `Voip`, `TollFree`, `PremiumRate`, `SharedCost`… (tous quand vide). |
| `$format`     | `PhoneFormat`     | `E164`                  | Voir ci-dessous.                                                                                    |
| `$multiple`   | `Multiple`        | `Error`                 | Plusieurs numéros dans une valeur : `Error`, `First` ou `List` (toujours une liste ; `$onInvalid` s'applique à chaque numéro : un numéro invalide est une erreur, retiré ou gardé nettoyé). |
| `$separators` | `list<string>`    | `['/', ';', ',', '\|']` | Séparateurs de plusieurs numéros.                                                                   |
| `$onInvalid`  | `OnInvalid`       | `Error`                 | `Error`, `Null` ou `Pass` (la valeur nettoyée).                                                     |

| `$format` (`PhoneFormat`)         | Exemple                  |
|-----------------------------------|--------------------------|
| `E164` (`e164`)                   | `+33612345678`           |
| `International` (`international`) | `+33 6 12 34 56 78`      |
| `National` (`national`)           | `06 12 34 56 78`         |
| `Rfc3966` (`rfc3966`)             | `tel:+33-6-12-34-56-78`  |
| `Region` (`region`)               | `GP`                     |
| `Type` (`type`)                   | `mobile`                 |
| `Object` (`object`)               | le `PhoneNumber`         |

## Erreurs

`invalid_phone_number`, avec les détails `expected`, `regions` et `reason` :

| `reason`            | Signification                                                                  |
|---------------------|--------------------------------------------------------------------------------|
| `unparsable`        | Pas un numéro de téléphone, ou un numéro national sans région.                 |
| `invalid`           | Valide dans aucune des régions candidates.                                     |
| `type_not_accepted` | Valide, mais d'un type absent de `$types`.                                     |
| `several_numbers`   | Plusieurs numéros avec `Multiple::Error`.                                      |
