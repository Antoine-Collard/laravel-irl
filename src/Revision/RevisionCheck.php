<?php

namespace AntoineCollard\LaravelIrl\Revision;

use AntoineCollard\LaravelIrl\Territory;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Whether the annual IRL revision of a residential lease may be applied.
 *
 * It covers the rules that do not depend on reading the lease itself:
 * the one-year deadline and no retroactivity (loi n° 89-462, art. 17-1),
 * the F/G energy freeze and the bail mobilité. The lease must still contain
 * a revision clause.
 */
final readonly class RevisionCheck
{
    /**
     * @param  list<Blocker>  $blockers
     */
    private function __construct(
        public array $blockers,
        public DateTimeImmutable $reviewDate,
        public DateTimeImmutable $deadline,
        public ?DateTimeImmutable $appliesFrom,
    ) {}

    /**
     * @param  DateTimeInterface  $reviewDate  Date set by the lease for the revision, usually its anniversary.
     * @param  DateTimeInterface  $requestDate  Date the landlord asks the tenant for the revised rent.
     * @param  DateTimeInterface  $lastSignedOn  Date the lease was last signed, renewed or tacitly renewed.
     */
    public static function for(
        Territory $territory,
        LeaseType $leaseType,
        ?EnergyClass $energyClass,
        DateTimeInterface $lastSignedOn,
        DateTimeInterface $reviewDate,
        DateTimeInterface $requestDate,
    ): self {
        $reviewDate = self::day($reviewDate);
        $requestDate = self::day($requestDate);
        $deadline = $reviewDate->modify('+1 year');
        $blockers = [];

        if ($leaseType === LeaseType::Mobility) {
            $blockers[] = Blocker::MobilityLease;
        }

        if ($energyClass === null) {
            $blockers[] = Blocker::EnergyClassUnknown;
        } elseif ($energyClass->isFrozen() && $lastSignedOn->format('Y-m-d') >= $territory->energyFreezeStartsOn()->format('Y-m-d')) {
            $blockers[] = Blocker::EnergyFreeze;
        }

        if ($requestDate >= $deadline) {
            $blockers[] = Blocker::DeadlinePassed;
        }

        return new self(
            blockers: $blockers,
            reviewDate: $reviewDate,
            deadline: $deadline,
            // No retroactivity: the revised rent runs from the request, at the earliest from the review date.
            appliesFrom: $blockers === [] ? max($reviewDate, $requestDate) : null,
        );
    }

    public function allowed(): bool
    {
        return $this->blockers === [];
    }

    /**
     * @return list<string>
     */
    public function messages(): array
    {
        return array_map(static fn (Blocker $blocker): string => $blocker->message(), $this->blockers);
    }

    private static function day(DateTimeInterface $date): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($date)->setTime(0, 0);
    }
}
