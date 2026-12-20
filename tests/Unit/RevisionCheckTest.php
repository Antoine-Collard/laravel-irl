<?php

use AntoineCollard\LaravelIrl\Revision\Blocker;
use AntoineCollard\LaravelIrl\Revision\EnergyClass;
use AntoineCollard\LaravelIrl\Revision\LeaseType;
use AntoineCollard\LaravelIrl\Revision\RevisionCheck;
use AntoineCollard\LaravelIrl\Territory;

function check(
    Territory $territory = Territory::Mainland,
    LeaseType $leaseType = LeaseType::Unfurnished,
    ?EnergyClass $energyClass = EnergyClass::D,
    string $lastSignedOn = '2021-09-01',
    string $reviewDate = '2025-09-01',
    string $requestDate = '2025-09-15',
): RevisionCheck {
    return RevisionCheck::for(
        $territory,
        $leaseType,
        $energyClass,
        new DateTimeImmutable($lastSignedOn),
        new DateTimeImmutable($reviewDate),
        new DateTimeImmutable($requestDate),
    );
}

it('allows an ordinary revision from the request date', function () {
    $check = check();

    expect($check->allowed())->toBeTrue()
        ->and($check->blockers)->toBe([])
        ->and($check->appliesFrom?->format('Y-m-d'))->toBe('2025-09-15')
        ->and($check->deadline->format('Y-m-d'))->toBe('2026-09-01');
});

it('never applies before the review date', function () {
    expect(check(requestDate: '2025-08-01')->appliesFrom?->format('Y-m-d'))->toBe('2025-09-01');
});

it('closes the revision one year after the review date', function () {
    expect(check(requestDate: '2026-08-31')->allowed())->toBeTrue()
        ->and(check(requestDate: '2026-09-01')->blockers)->toBe([Blocker::DeadlinePassed]);
});

it('freezes F and G homes on leases signed since 24 August 2022', function (EnergyClass $class) {
    expect(check(energyClass: $class, lastSignedOn: '2022-08-24')->blockers)->toBe([Blocker::EnergyFreeze])
        ->and(check(energyClass: $class, lastSignedOn: '2022-08-23')->allowed())->toBeTrue();
})->with([EnergyClass::F, EnergyClass::G]);

it('starts the freeze on 1 July 2024 overseas', function () {
    expect(check(Territory::Overseas, energyClass: EnergyClass::G, lastSignedOn: '2023-05-10')->allowed())->toBeTrue()
        ->and(check(Territory::Overseas, energyClass: EnergyClass::G, lastSignedOn: '2024-07-01')->blockers)->toBe([Blocker::EnergyFreeze]);
});

it('applies the mainland freeze date in Corsica', function () {
    expect(check(Territory::Corsica, energyClass: EnergyClass::F, lastSignedOn: '2023-05-10')->blockers)->toBe([Blocker::EnergyFreeze]);
});

it('does not freeze an E home', function () {
    expect(check(energyClass: EnergyClass::E, lastSignedOn: '2025-01-01')->allowed())->toBeTrue();
});

it('asks for the energy class before deciding', function () {
    expect(check(energyClass: null)->blockers)->toBe([Blocker::EnergyClassUnknown]);
});

it('never revises a bail mobilité', function () {
    expect(check(leaseType: LeaseType::Mobility)->blockers)->toBe([Blocker::MobilityLease]);
});

it('lists every reason and gives no start date when blocked', function () {
    $check = check(leaseType: LeaseType::Mobility, energyClass: EnergyClass::G, lastSignedOn: '2024-01-01', requestDate: '2027-01-01');

    expect($check->blockers)->toBe([Blocker::MobilityLease, Blocker::EnergyFreeze, Blocker::DeadlinePassed])
        ->and($check->appliesFrom)->toBeNull()
        ->and($check->messages())->toHaveCount(3)->each->toBeString();
});
