<?php

use App\Dati\SorgenteDati;
use App\Dati\TipoSorgente;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    $this->sorgente = new SorgenteDati(DB::connection('dropediarete'), calcoloDiretto: false); // tabelle dei vecchi cron
});

/** Timestamp Unix di un'ora locale (Europe/Rome). */
function ts(string $dataOra): int
{
    return CarbonImmutable::parse($dataOra, 'Europe/Rome')->getTimestamp();
}

function rigaWlink2(int $stazione, string $dataOra, array $valori = []): void
{
    DB::connection('dropediarete')->table('dati_stazioni_wlink2')->insert(array_merge([
        'id_stazione' => $stazione,
        'data_inserimento' => $dataOra,
        'timestamp' => ts($dataOra),
        'temp' => 10.0, 'ur' => 80, 'dew_point' => 6.5, 'w_speed_last' => 3.04, 'w_dir_last' => 200,
        'w_speed_hi_10_min' => 7.0, 'w_chill' => 9.0, 'heat_index' => 10.0, 'pressure' => 1013.25,
        'rain_day' => 1.2, 'rain_rate_last' => 0.0, 'rain_rate_hi_15_min' => 0.0, 'uv' => 1.0, 'rad_sol' => 120,
    ], $valori));
}

// ---- Classiche --------------------------------------------------------------------------

it('legge ultima osservazione e riepilogo di una stazione classica', function () {
    $db = DB::connection('dropediarete');
    $base = ['idStazione' => 6, 'WindTx' => '', 'IssRecept' => ''];
    $db->table('DropediaLastRedData')->insert($base + ['data' => '2026-12-07 00:00:00', 'ora' => '09:50:00', 'TAttu' => '4.0']);
    $db->table('DropediaLastRedData')->insert([
        $base + ['data' => '2026-12-07 00:00:00', 'ora' => '10:00:00', 'TAttu' => '4,5', 'TMax' => '6.1', 'Tmin' => '-1.2',
            'UR' => '91', 'DP' => '3.1', 'WSpeed' => '2.0', 'WDirection' => '100', 'WRun' => '1.5',
            'WHighSpeed' => '12.3', 'WHighDir' => 'NNE', 'WChill' => '3.9', 'HI' => '4.5', 'Press' => '1018.2',
            'Rain' => '0.0', 'RainRate' => ''],
    ]);
    $db->table('riepilogogiornalierodropedia')->insert([
        'IdStazione' => 6, 'TMax' => '6.1', 'TMin' => '-1.2', 'PMax' => '1019', 'PMin' => '1015', 'DPMax' => '3.5',
        'DPMIN' => '-2', 'WRMax' => '12.3', 'WCMin' => '-3', 'RRMax' => '0', 'HIMax' => '6', 'URMax' => '95', 'URMin' => '70',
    ]);

    $o = $this->sorgente->ultimaOsservazione(6, 2);
    expect($o->sorgente)->toBe(TipoSorgente::Classica)
        ->and($o->dataOra->format('Y-m-d H:i:s'))->toBe('2026-12-07 10:00:00')
        ->and($o->temperatura)->toBe(4.5)              // virgola decimale accettata
        ->and($o->temperaturaMin)->toBe(-1.2)
        ->and($o->ventoDirezione)->toBe('E')           // 100 gradi
        ->and($o->ventoRafficaMaxDirezione)->toBe('NNE')
        ->and($o->intensitaPioggia)->toBeNull();       // campo vuoto

    $r = $this->sorgente->riepilogoGiorno(6, 2);
    expect($r->temperaturaMax)->toBe(6.1)
        ->and($r->puntoRugiadaMin)->toBe(-2.0)
        ->and($r->umiditaMin)->toBe(70.0)
        ->and($r->pioggiaTotale)->toBeNull();
});

// ---- WeatherLink v1 ---------------------------------------------------------------------

it('legge l\'ultima riga di WeatherLink v1 con gli estremi del giorno salvati nella riga', function () {
    $db = DB::connection('dropediarete');
    $db->table('dati_stazioni_wlink1')->insert(['id_stazione' => 43, 'timestamp' => ts('2022-04-02 17:00:00'), 'temp' => 11.0]);
    $db->table('dati_stazioni_wlink1')->insert([
        ['id_stazione' => 43, 'timestamp' => ts('2022-04-02 17:30:00'), 'temp' => 12.34, 'temp_day_high' => 15.06,
            'temp_day_low' => 3.0, 'rh' => 55, 'wind' => 4.44, 'wind_dir' => 250, 'wind_day_high' => 20,
            'rain_day_in' => 0.25, 'rain_rate_day_high' => 1.5, 'rh_day_high' => 90, 'rh_day_low' => 40,
            'pressure_day_high' => 1020, 'pressure_day_low' => 1010],
    ]);

    $o = $this->sorgente->ultimaOsservazione(43, 6);
    expect($o->sorgente)->toBe(TipoSorgente::WeatherLinkV1)
        ->and($o->dataOra->format('d/m/Y H:i:s'))->toBe('02/04/2022 17:30:00')
        ->and($o->temperatura)->toBe(12.3)
        ->and($o->temperaturaMax)->toBe(15.1)
        ->and($o->ventoDirezione)->toBe('W')
        ->and($o->ventoRafficaMaxDirezione)->toBe('250')
        ->and($o->pioggia)->toBe(0.3);

    $r = $this->sorgente->riepilogoGiorno(43, 6);
    expect($r->umiditaMax)->toBe(90.0)
        ->and($r->intensitaPioggiaMax)->toBe(1.5)
        ->and($r->pioggiaTotale)->toBe(0.25);
});

// ---- WeatherLink v2 ---------------------------------------------------------------------

it('calcola gli estremi WeatherLink v2 solo sulla stazione richiesta', function () {
    rigaWlink2(241842, '2026-12-07 06:00:00', ['temp' => -2.0, 'w_speed_hi_10_min' => 5.0]);
    rigaWlink2(241842, '2026-12-07 10:00:00', ['temp' => 4.04]);
    rigaWlink2(241842, '2026-12-06 14:00:00', ['temp' => 15.0]);              // giorno prima: escluso
    rigaWlink2(196157, '2026-12-07 08:00:00', ['temp' => 30.0, 'w_speed_hi_10_min' => 99.0]); // altra stazione

    $o = $this->sorgente->ultimaOsservazione(241842, 5);
    expect($o->sorgente)->toBe(TipoSorgente::WeatherLinkV2)
        ->and($o->dataOra->format('d/m/Y H:i:s'))->toBe('07/12/2026 10:00:00')
        ->and($o->temperatura)->toBe(4.0)
        ->and($o->temperaturaMax)->toBe(4.0)    // il vecchio codice qui dava 30, la massima dell'altra stazione
        ->and($o->temperaturaMin)->toBe(-2.0)
        ->and($o->ventoRafficaMax)->toBe(7.0)
        ->and($o->ventoVelocita)->toBe(3.0)
        ->and($o->ventoDirezione)->toBe('S')
        ->and($o->uv)->toBe(1.0);
});

it('fa il riepilogo WeatherLink v2 del giorno dell\'ultimo dato e ripiega sull\'ultima intensità di pioggia', function () {
    rigaWlink2(196157, '2026-12-07 06:00:00', ['temp' => -1.0, 'ur' => 99, 'rain_day' => 0.4, 'rain_rate_last' => 2.5]);
    rigaWlink2(196157, '2026-12-07 10:00:00', ['temp' => 5.5, 'ur' => 70, 'rain_day' => 1.6]);
    rigaWlink2(196157, '2026-12-06 23:30:00', ['temp' => 20.0]);              // giorno prima: escluso

    $r = $this->sorgente->riepilogoGiorno(196157, 7);
    expect($r->temperaturaMax)->toBe(5.5)
        ->and($r->temperaturaMin)->toBe(-1.0)
        ->and($r->umiditaMax)->toBe(99.0)
        ->and($r->pioggiaTotale)->toBe(1.6)
        ->and($r->intensitaPioggiaMax)->toBe(2.5);   // rain_rate_hi_15_min sempre 0
});

it('restituisce null per una stazione senza dati', function (int $idTipoLink) {
    expect($this->sorgente->ultimaOsservazione(999, $idTipoLink))->toBeNull()
        ->and($this->sorgente->riepilogoGiorno(999, $idTipoLink))->toBeNull();
})->with([2, 5, 6]);
