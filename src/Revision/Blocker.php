<?php

namespace AntoineCollard\LaravelIrl\Revision;

/**
 * Why a rent may not be revised.
 */
enum Blocker: string
{
    case MobilityLease = 'mobility_lease';
    case EnergyClassUnknown = 'energy_class_unknown';
    case EnergyFreeze = 'energy_freeze';
    case DeadlinePassed = 'deadline_passed';

    public function message(): string
    {
        return match ($this) {
            self::MobilityLease => 'Le loyer d’un bail mobilité ne peut pas être révisé en cours de bail.',
            self::EnergyClassUnknown => 'La classe énergie du DPE est inconnue : impossible de savoir si le gel des loyers F et G s’applique.',
            self::EnergyFreeze => 'Logement classé F ou G : la révision est interdite pour un bail signé, renouvelé ou tacitement reconduit depuis l’entrée en vigueur du gel.',
            self::DeadlinePassed => 'Le bailleur avait un an à compter de la date de révision pour la demander : ce délai est dépassé.',
        };
    }
}
