<?php

namespace App\Dati;

use Carbon\CarbonImmutable;

/** Ultima misura di qualità dell'aria (tabella dati_stazioni_qaria). Concentrazioni in µg/m³. */
final readonly class QualitaAria
{
    public function __construct(
        public ?CarbonImmutable $dataOra,
        public ?float $pm1,
        public ?float $pm25,
        public ?float $pm10,
        public ?float $aqi,
        public ?string $aqiDescrizione,
        public ?float $aqiUnOra,
        public ?string $aqiUnOraDescrizione,
        public ?float $aqiNowcast,
        public ?string $aqiNowcastDescrizione,
    ) {}
}
