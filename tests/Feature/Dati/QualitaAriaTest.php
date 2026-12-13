<?php

use App\Dati\SorgenteDati;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    Cache::flush();
    $this->sorgente = new SorgenteDati(DB::connection('dropediarete'));
    $this->riga = fn (int $id, int $timestamp, float $pm10) => DB::connection('dropediarete')->table('dati_stazioni_qaria')
        ->insert(['id_stazione' => $id, 'timestamp' => $timestamp, 'pm_10' => $pm10]);
});

it('prende la misura con il timestamp più recente tra le ultime inserite', function () {
    ($this->riga)(241842, 1_765_600_000, 10.0);
    ($this->riga)(241842, 1_765_600_600, 30.0);
    ($this->riga)(241842, 1_765_600_300, 20.0); // arrivata in ritardo: non è la più recente
    ($this->riga)(5, 1_765_700_000, 99.0);      // altra stazione

    expect($this->sorgente->ultimaQualitaAria(241842)->pm10)->toBe(30.0);
});

it('restituisce null per una stazione senza misure, senza cercarla nella tabella', function () {
    ($this->riga)(241842, 1_765_600_000, 10.0);
    $this->sorgente->ultimaQualitaAria(241842); // riempie la cache

    DB::connection('dropediarete')->enableQueryLog();
    expect($this->sorgente->ultimaQualitaAria(77))->toBeNull()
        ->and(DB::connection('dropediarete')->getQueryLog())->toBeEmpty();
});
