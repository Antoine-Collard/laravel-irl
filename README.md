# Laravel IRL

[![tests](https://github.com/Antoine-Collard/laravel-irl/actions/workflows/tests.yml/badge.svg)](https://github.com/Antoine-Collard/laravel-irl/actions/workflows/tests.yml)
[![Packagist](https://img.shields.io/packagist/v/antoine-collard/laravel-irl.svg)](https://packagist.org/packages/antoine-collard/laravel-irl)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md)

French rent revision for Laravel. It reads the official **IRL** (indice de référence des loyers) straight from INSEE, computes the revised rent to the cent without a single float, and checks the legal conditions that block a revision.

> En français : révision des loyers d'habitation pour Laravel. Les indices IRL officiels de l'INSEE (métropole, Corse, départements d'outre-mer), le loyer révisé au centime près, et les règles de la loi de 1989 qui empêchent une révision (délai d'un an, gel des logements F et G, bail mobilité).

It comes out of [LoyerPlus](https://loyerplus.fr), a rent management service for French landlords, where the same rules run in production.

## Why

Revising a rent looks like one line of arithmetic. In practice:

- INSEE publishes **three** IRL series since 2022-Q3: mainland France, Corsica, and the overseas departments. Before that quarter, all three use the mainland index.
- The revised rent must be exact. `850 * 145.78 / 144.64` in floats is `856.6993915929204`; this package works in integer hundredths and rounds half up once, at the end.
- A revision can be **forbidden**: homes rated F or G on leases signed or renewed since 24 August 2022 (1 July 2024 overseas), a request more than a year after the review date, a *bail mobilité*.

## Installation

```bash
composer require antoine-collard/laravel-irl
```

Laravel 11, 12 and 13, PHP 8.2 or later. No API key: the INSEE BDM API is public.

Optionally publish the config (endpoint, timeout, cache duration and store):

```bash
php artisan vendor:publish --tag=irl-config
```

## Usage

### Index values

```php
use AntoineCollard\LaravelIrl\Facades\Irl;
use AntoineCollard\LaravelIrl\Territory;

Irl::latest()->value;                          // "148.06" (2026-Q3)
Irl::value('2025-Q2')->value;                  // "146.68"
Irl::value('T2 2025', Territory::Corsica)->value; // "144.56"

Territory::tryFromPostalCode('97400');         // Territory::Overseas
Territory::tryFromPostalCode('20000');         // Territory::Corsica
Territory::tryFromPostalCode('97133');         // null: Saint-Barthélemy has no IRL series
```

Quarters accept `2025-Q2` (INSEE), `Q2 2025` and `T2 2025` (French leases), or a `Quarter` object.

### Revised rent

```php
$revision = Irl::revise('850.00', '2025-Q4');  // 2025-Q4 against 2024-Q4

$revision->revisedRent;       // "856.70"
$revision->exactRevisedRent;  // "856.6993915929"
$revision->increase;          // "6.70"
$revision->indexChange();     // "0.79" (percent)
$revision->toArray();         // every figure as a string, ready for JSON or a PDF
```

Use `Irl::reviseBetween('850', '2024-Q4', '2025-Q4')` when the lease names its own base quarter. Amounts accept `850`, `850.00`, `850,00` and `1 000,00`.

### Is the revision allowed?

```php
use AntoineCollard\LaravelIrl\Revision\EnergyClass;
use AntoineCollard\LaravelIrl\Revision\LeaseType;
use AntoineCollard\LaravelIrl\Revision\RevisionCheck;

$check = RevisionCheck::for(
    territory: Territory::Mainland,
    leaseType: LeaseType::Unfurnished,
    energyClass: EnergyClass::G,
    lastSignedOn: new DateTimeImmutable('2023-03-01'), // signed, renewed or tacitly renewed
    reviewDate: new DateTimeImmutable('2025-03-01'),
    requestDate: now(),
);

$check->allowed();     // false
$check->blockers;      // [Blocker::EnergyFreeze]
$check->messages();    // French explanations, ready to show to a landlord
$check->appliesFrom;   // date the revised rent applies from: never before the request (no retroactivity)
$check->deadline;      // one year after the review date
```

| Blocker | Rule |
|---|---|
| `EnergyFreeze` | F or G home, lease signed, renewed or tacitly renewed since 24/08/2022 (01/07/2024 overseas). Loi Climat et résilience n° 2021-1104. |
| `EnergyClassUnknown` | The DPE class is needed to know whether the freeze applies. |
| `DeadlinePassed` | The landlord has one year from the review date to ask (loi n° 89-462, art. 17-1). |
| `MobilityLease` | The rent of a *bail mobilité* cannot be revised during the lease. |

The check does not read the lease: it assumes a revision clause exists.

### Console

```bash
php artisan irl:show                    # last four quarters, mainland
php artisan irl:show overseas --quarters=8 --fresh
```

```
IRL — France métropolitaine (hors Corse)
+-----------+--------+-----------+
| Trimestre | IRL    | Sur un an |
+-----------+--------+-----------+
| T3 2026   | 148.06 | 1.57 %    |
| T2 2026   | 148.37 | 1.15 %    |
| T1 2026   | 146.60 | 0.78 %    |
| T4 2025   | 145.78 | 0.79 %    |
+-----------+--------+-----------+
```

## Data and caching

Series are read from the [INSEE BDM SDMX API](https://www.insee.fr/fr/information/2868055) (idBank `001515333`, `010760507`, `010760509`) and cached for a day: INSEE publishes a new quarter around mid-January, April, July and October. Set `IRL_CACHE_SECONDS=0` to disable the cache. Network or format errors raise `InseeUnavailable` and are never cached.

## Quality

- Every amount is a decimal string; calculations run on integers.
- Pest tests on PHP 8.2 to 8.5 and Laravel 11 to 13, against real INSEE responses.
- Larastan at level max, Pint.
- A weekly CI job reads the live INSEE series, so a change of API or format is caught before users notice.

```bash
composer check   # pint --test, phpstan, pest
```

## Author

[Antoine Collard](https://antoine-collard.fr), freelance Laravel and Vue developer. Also the author of [facturx-laravel-rust](https://github.com/Antoine-Collard/facturx-laravel-rust).

## License

MIT. See [LICENSE.md](LICENSE.md).
