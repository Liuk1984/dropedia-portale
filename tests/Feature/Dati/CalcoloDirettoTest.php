<?php

use App\Dati\Periodo;
use App\Dati\SorgenteDati;
use App\Dati\TipoSorgente;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

/** Stazioni classiche calcolate da DatiStazioniDrop, senza le tabelle dei vecchi cron (M5). */
beforeEach(function () {
    $this->preparaDropediarete();
    $this->sorgente = new SorgenteDati(DB::connection('dropediarete'), calcoloDiretto: true);
    $misura = fn (int $id, string $giorno, string $ora, array $valori) => DB::connection('dropediarete')->table('DatiStazioniDrop')->insert([
        'IdStazione' => $id, 'data' => $giorno.' 00:00:00', 'ora' => $ora, 'rad_sol' => '0',
    ] + $valori);
    // Stazione TXT (tipo 2): pioggia per intervallo
    $misura(6, '2026-12-01', '10:00:00', ['TAttu' => '3.0', 'TMin' => '1.0', 'UR' => '90', 'Press' => '1010.2', 'WHighSpeed' => '20', 'Rain' => '0.4', 'RainRate' => '1.2', 'DP' => '1.5', 'WChill' => '1.0', 'HI' => '3.0']);
    $misura(6, '2026-12-09', '08:00:00', ['TAttu' => '-1.5', 'TMin' => '-2.0', 'UR' => '95', 'Press' => '1020.0', 'WHighSpeed' => '8', 'Rain' => '0.2', 'RainRate' => '0', 'DP' => '-2.0', 'WChill' => '-3.0', 'HI' => '-1.5']);
    $misura(6, '2026-12-09', '14:00:00', ['TAttu' => '6.2', 'TMin' => '-2.0', 'UR' => '60', 'Press' => '1018.0', 'WHighSpeed' => '31', 'Rain' => '0.6', 'RainRate' => '2.5', 'DP' => '0.5', 'WChill' => '', 'HI' => '6.2']);
    $misura(6, '2025-12-31', '23:50:00', ['TAttu' => '-9.0', 'UR' => '99', 'Press' => '1030', 'WHighSpeed' => '5', 'Rain' => '5']); // anno scorso
    // Stazione XML (tipo 1): pioggia cumulata del giorno
    $misura(30, '2026-12-08', '10:00:00', ['TAttu' => '5', 'Rain' => '1.0']);
    $misura(30, '2026-12-08', '18:00:00', ['TAttu' => '7', 'Rain' => '3.5']);
    $misura(30, '2026-12-09', '09:00:00', ['TAttu' => '4', 'Rain' => '0.5']);
});

it('legge l\'ultima misura direttamente da DatiStazioniDrop', function () {
    $o = $this->sorgente->ultimaOsservazione(6, 2);

    expect($o->sorgente)->toBe(TipoSorgente::Classica)
        ->and($o->dataOra->format('Y-m-d H:i'))->toBe('2026-12-09 14:00')
        ->and($o->temperatura)->toBe(6.2)
        ->and($o->temperaturaMin)->toBe(-2.0);
});

it('calcola il riepilogo del giorno dell\'ultima misura', function () {
    $r = $this->sorgente->riepilogoGiorno(6, 2);

    expect($r->temperaturaMax)->toBe(6.2)->and($r->temperaturaMin)->toBe(-1.5)
        ->and($r->umiditaMin)->toBe(60.0)->and($r->rafficaMax)->toBe(31.0)
        ->and($r->windChillMin)->toBe(-3.0) // il campo vuoto non conta come zero
        ->and($r->intensitaPioggiaMax)->toBe(2.5);
});

it('calcola mese e anno con la pioggia sommata per le stazioni TXT', function () {
    $oggi = CarbonImmutable::parse('2026-12-10');
    $mese = $this->sorgente->riepilogoPeriodo(6, 2, Periodo::Mese, $oggi);
    $anno = $this->sorgente->riepilogoPeriodo(6, 2, Periodo::Anno, $oggi);

    expect($mese->temperaturaMax)->toBe(6.2)->and($mese->temperaturaMin)->toBe(-1.5)
        ->and($mese->pressioneMax)->toBe(1020.0)->and($mese->pioggiaTotale)->toBe(1.2)
        ->and($anno->temperaturaMin)->toBe(-1.5); // il 31/12/2025 non è nell'anno
});

it('somma il massimo di ogni giorno per le stazioni XML', function () {
    $mese = $this->sorgente->riepilogoPeriodo(30, 1, Periodo::Mese, CarbonImmutable::parse('2026-12-10'));

    expect($mese->pioggiaTotale)->toBe(4.0);
});

it('non dà riepiloghi senza misure nel periodo', function () {
    expect($this->sorgente->riepilogoPeriodo(6, 2, Periodo::Mese, CarbonImmutable::parse('2026-11-10')))->toBeNull()
        ->and($this->sorgente->riepilogoGiorno(999, 2))->toBeNull()
        ->and($this->sorgente->ultimaOsservazione(999, 2))->toBeNull();
});

it('confronta il calcolo diretto con le tabelle dei vecchi cron', function () {
    DB::connection('dropediarete')->table('StazioniDropedia')->insert(
        ['Id' => 6, 'Nome' => 'Seregno Centro', 'IdTipoLink' => 2, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => ''],
    );

    $this->artisan('dropedia:confronta-riepiloghi')
        ->expectsOutputToContain('Seregno Centro (n. 6, tipo 2)')
        ->expectsOutputToContain('presente nel calcolo diretto, assente nelle tabelle')
        ->expectsOutputToContain('Stazioni classiche confrontate: 1; con differenze: 1.')
        ->assertExitCode(0);
});

it('scarta i valori impossibili e i codici di dato mancante', function () {
    $misura = fn (string $ora, array $v) => DB::connection('dropediarete')->table('DatiStazioniDrop')->insert(
        ['IdStazione' => 50, 'data' => '2026-12-05 00:00:00', 'ora' => $ora, 'rad_sol' => '0'] + $v);
    $misura('10:00:00', ['TAttu' => '4.0', 'UR' => '80', 'Press' => '1012.0', 'RainRate' => '1.0']);
    $misura('10:15:00', ['TAttu' => '-90', 'UR' => '-90', 'Press' => '6.7', 'RainRate' => '886.2']);
    $misura('10:30:00', ['TAttu' => '1745.7', 'UR' => '75', 'Press' => '1013.5', 'RainRate' => '0']);

    $mese = $this->sorgente->riepilogoPeriodo(50, 2, Periodo::Mese, CarbonImmutable::parse('2026-12-10'));

    expect($mese->temperaturaMax)->toBe(4.0)->and($mese->temperaturaMin)->toBe(4.0)
        ->and($mese->umiditaMin)->toBe(75.0)->and($mese->pressioneMin)->toBe(1012.0)
        ->and($mese->intensitaPioggiaMax)->toBe(1.0);
});
