<?php

use App\Dati\Periodo;
use App\Dati\SorgenteDati;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    $this->sorgente = new SorgenteDati(DB::connection('dropediarete'), calcoloDiretto: false); // tabelle dei vecchi cron
    $this->oggi = CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Rome');
});

/** Riga di dati_stazioni_wlink2 con valori di base sovrascrivibili. */
function misuraWlink2(int $stazione, string $dataOra, array $valori = []): void
{
    DB::connection('dropediarete')->table('dati_stazioni_wlink2')->insert(array_merge([
        'id_stazione' => $stazione,
        'data_inserimento' => $dataOra,
        'timestamp' => CarbonImmutable::parse($dataOra, 'Europe/Rome')->getTimestamp(),
        'temp' => 10.0, 'ur' => 80, 'pressure' => 1013.0, 'dew_point' => 5.0, 'w_chill' => 9.0,
        'heat_index' => 10.0, 'w_speed_hi_10_min' => 5.0, 'rain_rate_hi_15_min' => 0.0, 'rain_rate_last' => 0.0,
        'rain_day' => 0.0, 'rain_month' => null, 'rain_year' => null, 'uv' => 0.5, 'rad_sol' => 100,
    ], $valori));
}

it('legge i riepiloghi di mese e anno delle stazioni classiche dalle tabelle del cron', function (int $idTipoLink) {
    $db = DB::connection('dropediarete');
    $riga = ['IdStazione' => 6, 'TMax' => '15.2', 'TMin' => '-3,1', 'PMax' => '1031', 'PMin' => '995', 'DPMax' => '9',
        'DPMIN' => '-8', 'WRMax' => '45.0', 'WCMin' => '-6', 'RRMax' => '12.4', 'HIMax' => '15', 'URMax' => '99', 'URMin' => '31'];
    $db->table('dropediacurrentmonthriepilogue')->insert($riga + ['totRain' => 42.6]);
    $db->table('dropediacurrentyearriepilogue')->insert(['TMax' => '35.8', 'totRain' => 980.4] + $riga);

    $mese = $this->sorgente->riepilogoPeriodo(6, $idTipoLink, Periodo::Mese, $this->oggi);
    $anno = $this->sorgente->riepilogoPeriodo(6, $idTipoLink, Periodo::Anno, $this->oggi);

    expect($mese->temperaturaMax)->toBe(15.2)
        ->and($mese->temperaturaMin)->toBe(-3.1)
        ->and($mese->puntoRugiadaMin)->toBe(-8.0)
        ->and($mese->pioggiaTotale)->toBe(42.6)
        ->and($anno->temperaturaMax)->toBe(35.8)
        ->and(round($anno->pioggiaTotale, 1))->toBe(980.4);
})->with(['classica' => 2, 'WeatherLink v1 (usa le tabelle classiche)' => 6]);

it('aggrega WeatherLink v2 sul mese in corso, solo per la stazione richiesta', function () {
    misuraWlink2(241842, '2026-12-01 03:00:00', ['temp' => -4.5, 'ur' => 99, 'rain_month' => 3.0]);
    misuraWlink2(241842, '2026-12-07 10:15:00', ['temp' => 20.6, 'ur' => 52, 'rain_month' => 7.2, 'rain_rate_last' => 3.3]);
    misuraWlink2(241842, '2026-11-30 23:50:00', ['temp' => 25.0, 'rain_month' => 80.0]);  // mese prima: escluso
    misuraWlink2(196157, '2026-12-05 12:00:00', ['temp' => 30.0, 'w_speed_hi_10_min' => 99]); // altra stazione

    $r = $this->sorgente->riepilogoPeriodo(241842, 5, Periodo::Mese, $this->oggi);

    expect($r->temperaturaMax)->toBe(20.6)
        ->and($r->temperaturaMin)->toBe(-4.5)
        ->and($r->umiditaMax)->toBe(99.0)
        ->and($r->rafficaMax)->toBe(5.0)
        ->and($r->pioggiaTotale)->toBe(7.2)              // massimo di rain_month
        ->and($r->intensitaPioggiaMax)->toBe(3.3)        // rain_rate_hi_15_min sempre 0: ultima intensità
        ->and($r->uvMax)->toBe(0.5);
});

it('aggrega WeatherLink v2 sull\'anno in corso con la colonna rain_year', function () {
    misuraWlink2(196157, '2026-01-01 00:30:00', ['temp' => -9.0, 'rain_year' => 0.2]);
    misuraWlink2(196157, '2026-07-20 15:00:00', ['temp' => 36.4, 'rain_year' => 610.5]);
    misuraWlink2(196157, '2025-12-31 23:00:00', ['temp' => -15.0, 'rain_year' => 900.0]); // anno prima: escluso

    $r = $this->sorgente->riepilogoPeriodo(196157, 7, Periodo::Anno, $this->oggi);

    expect($r->temperaturaMin)->toBe(-9.0)
        ->and($r->temperaturaMax)->toBe(36.4)
        ->and($r->pioggiaTotale)->toBe(610.5);
});

it('senza pioggia cumulata somma i massimi giornalieri, contando una volta le righe ripetute', function () {
    misuraWlink2(241842, '2026-12-02 08:00:00', ['rain_day' => 1.0]);
    misuraWlink2(241842, '2026-12-02 20:00:00', ['rain_day' => 4.5]);
    misuraWlink2(241842, '2026-12-02 20:00:00', ['rain_day' => 4.5]);   // riga ripetuta dal parser
    misuraWlink2(241842, '2026-12-03 09:00:00', ['rain_day' => 2.0]);

    $r = $this->sorgente->riepilogoPeriodo(241842, 5, Periodo::Mese, $this->oggi);

    expect($r->pioggiaTotale)->toBe(6.5);
});

it('restituisce null senza dati nel periodo', function (int $idTipoLink) {
    expect($this->sorgente->riepilogoPeriodo(999, $idTipoLink, Periodo::Mese, $this->oggi))->toBeNull();
})->with([2, 5]);

it('descrive il periodo in italiano', function () {
    expect(Periodo::Mese->descrizione($this->oggi))->toBe('dicembre 2026')
        ->and(Periodo::Anno->descrizione($this->oggi))->toBe('2026');
});
