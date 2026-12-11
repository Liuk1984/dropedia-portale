<?php

use App\Dati\SorgenteDati;
use App\Mail\AvvisoStazioniFerme;
use App\Models\StatoStazione;
use App\Monitoraggio\StazioniFerme;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    Mail::fake();
    config(['monitoraggio.destinatari' => ['team@example.com']]);
    $base = ['IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'IdTipoLink' => 2];
    foreach ([
        $base + ['Id' => 6, 'Nome' => 'Seregno Centro', 'Dismessa' => 0],
        $base + ['Id' => 7, 'Nome' => 'Bellusco', 'Dismessa' => 0],
        $base + ['Id' => 8, 'Nome' => 'Vecchia dismessa', 'Dismessa' => 1],
        ['IdTipoLink' => 4] + $base + ['Id' => 9, 'Nome' => 'Capaccio senza lettore', 'Dismessa' => 0],
    ] as $riga) {
        DB::connection('dropediarete')->table('StazioniDropedia')->insert($riga);
    }
    $this->misura = fn (int $id, string $quando) => DB::connection('dropediarete')->table('DatiStazioniDrop')->insert([
        'IdStazione' => $id, 'data' => substr($quando, 0, 10).' 00:00:00', 'ora' => substr($quando, 11).':00', 'TAttu' => '5', 'rad_sol' => '0',
    ]);
    $this->controllo = new StazioniFerme(new SorgenteDati(DB::connection('dropediarete')), 3);
});

it('al primo controllo registra le stazioni ferme senza avvisare', function () {
    ($this->misura)(6, '2026-12-11 09:00');
    ($this->misura)(7, '2026-11-01 09:00');

    $esito = $this->controllo->controlla(CarbonImmutable::parse('2026-12-11 10:00'));

    expect($esito['primoControllo'])->toBeTrue()->and($esito['nuoveFerme'])->toBe([])
        ->and(StatoStazione::query()->orderBy('id_stazione')->pluck('ferma', 'id_stazione')->all())->toBe([6 => false, 7 => true]);
});

it('avvisa quando una stazione si ferma e quando riparte, una volta sola', function () {
    ($this->misura)(6, '2026-12-11 09:00');
    ($this->misura)(7, '2026-12-11 09:00');
    $this->controllo->controlla(CarbonImmutable::parse('2026-12-11 10:00'));

    ($this->misura)(7, '2026-12-11 13:00');
    $esito = $this->controllo->controlla(CarbonImmutable::parse('2026-12-11 13:10'));
    expect(array_column($esito['nuoveFerme'], 'nome'))->toBe(['Seregno Centro'])
        ->and($esito['nuoveFerme'][0]['ultimo']->format('H:i'))->toBe('09:00');

    expect($this->controllo->controlla(CarbonImmutable::parse('2026-12-11 14:10'))['nuoveFerme'])->toBe([]);

    ($this->misura)(6, '2026-12-11 15:00');
    $esito = $this->controllo->controlla(CarbonImmutable::parse('2026-12-11 15:10'));
    expect(array_column($esito['ripartite'], 'nome'))->toBe(['Seregno Centro'])
        ->and($esito['ripartite'][0]['ferma_dal']->format('H:i'))->toBe('09:00');
});

it('ignora le stazioni dismesse e quelle senza lettore dei dati', function () {
    $this->controllo->controlla(CarbonImmutable::parse('2026-12-11 10:00'));

    expect(StatoStazione::query()->pluck('id_stazione')->sort()->values()->all())->toBe([6, 7]);
});

it('manda l\'email al team solo quando cambia qualcosa', function () {
    CarbonImmutable::setTestNow('2026-12-11 10:00');
    ($this->misura)(6, '2026-12-11 09:00');
    ($this->misura)(7, '2026-12-11 09:00');
    $this->artisan('dropedia:controlla-stazioni-ferme')->expectsOutputToContain('Primo controllo')->assertExitCode(0);
    Mail::assertNothingOutgoing();

    CarbonImmutable::setTestNow('2026-12-11 13:30');
    ($this->misura)(7, '2026-12-11 13:00');
    $this->artisan('dropedia:controlla-stazioni-ferme')->expectsOutputToContain('Ferma: Seregno Centro')->assertExitCode(0);
    Mail::assertSent(AvvisoStazioniFerme::class, fn (AvvisoStazioniFerme $m) => $m->hasTo('team@example.com')
        && $m->envelope()->subject === 'Dropedia: 1 stazione ferma' && str_contains($m->render(), 'ultimo dato 11/12/2026 09:00'));
    CarbonImmutable::setTestNow();
});

it('è schedulato ogni ora', function () {
    $evento = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'dropedia:controlla-stazioni-ferme'));

    expect($evento->expression)->toBe('10 * * * *');
});
