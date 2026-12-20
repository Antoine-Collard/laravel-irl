<?php

beforeEach(fn () => $this->fakeInsee());

it('shows the latest quarters with their yearly change', function () {
    $this->artisan('irl:show', ['--quarters' => 2])
        ->expectsOutputToContain('France métropolitaine')
        ->expectsTable(['Trimestre', 'IRL', 'Sur un an'], [
            ['T3 2026', '148.06', '1.57 %'],
            ['T2 2026', '148.37', '1.15 %'],
        ])
        ->assertSuccessful();
});

it('shows another territory', function () {
    $this->artisan('irl:show', ['territory' => 'corsica', '--quarters' => 1])
        ->expectsOutputToContain('Corse')
        ->assertSuccessful();
});

it('rejects an unknown territory', function () {
    $this->artisan('irl:show', ['territory' => 'paris'])->assertExitCode(2);
});
