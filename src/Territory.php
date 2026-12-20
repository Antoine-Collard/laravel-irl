<?php

namespace AntoineCollard\LaravelIrl;

use DateTimeImmutable;

/**
 * Since the third quarter of 2022, INSEE publishes three IRL series.
 */
enum Territory: string
{
    case Mainland = 'mainland';
    case Corsica = 'corsica';
    case Overseas = 'overseas';

    /**
     * INSEE BDM series identifier (idBank).
     */
    public function seriesId(): string
    {
        return match ($this) {
            self::Mainland => '001515333',
            self::Corsica => '010760507',
            self::Overseas => '010760509',
        };
    }

    /**
     * First quarter of the territory's own series. Earlier revisions use
     * the mainland index, which was the only one published.
     */
    public function ownSeriesStartsAt(): Quarter
    {
        return match ($this) {
            self::Mainland => Quarter::of(2006, 1),
            self::Corsica, self::Overseas => Quarter::of(2022, 3),
        };
    }

    /**
     * Series that holds the index for this quarter.
     */
    public function seriesFor(Quarter $quarter): self
    {
        return $quarter->isBefore($this->ownSeriesStartsAt()) ? self::Mainland : $this;
    }

    /**
     * Rents of homes rated F or G may no longer be revised for leases signed,
     * renewed or tacitly renewed from this date (loi Climat et résilience
     * n° 2021-1104, art. 159; deferred for the overseas departments).
     */
    public function energyFreezeStartsOn(): DateTimeImmutable
    {
        return match ($this) {
            self::Mainland, self::Corsica => new DateTimeImmutable('2022-08-24'),
            self::Overseas => new DateTimeImmutable('2024-07-01'),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Mainland => 'France métropolitaine (hors Corse)',
            self::Corsica => 'Corse',
            self::Overseas => 'Guadeloupe, Martinique, Guyane, La Réunion, Mayotte',
        };
    }

    /**
     * Territory of a French postal code, or null where the IRL series do not
     * apply (Saint-Barthélemy, Saint-Martin, Saint-Pierre-et-Miquelon, the
     * Pacific collectivities, Monaco).
     */
    public static function tryFromPostalCode(string $postalCode): ?self
    {
        $postalCode = preg_replace('/\s+/', '', $postalCode) ?? '';

        if (preg_match('/^\d{5}$/', $postalCode) !== 1) {
            return null;
        }

        if (in_array($postalCode, ['97133', '97150'], true)) {
            return null;
        }

        $department = substr($postalCode, 0, 3);

        if (in_array($department, ['971', '972', '973', '974', '976'], true)) {
            return self::Overseas;
        }

        if (str_starts_with($postalCode, '97') || str_starts_with($postalCode, '98')) {
            return null;
        }

        if (str_starts_with($postalCode, '20')) {
            return self::Corsica;
        }

        return $postalCode === '00000' ? null : self::Mainland;
    }
}
