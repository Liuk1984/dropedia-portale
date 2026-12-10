<?php

namespace App\Dati;

use Carbon\CarbonImmutable;

/**
 * Ultima osservazione di una stazione, con gli stessi campi della vecchia classe Osservazione.
 * I valori mancanti sono null. Le unità sono quelle salvate nel DB.
 */
final readonly class Osservazione
{
    public function __construct(
        public int $idStazione,
        public TipoSorgente $sorgente,
        public ?CarbonImmutable $dataOra,
        public ?float $temperatura,
        public ?float $temperaturaMax,
        public ?float $temperaturaMin,
        public ?float $umidita,
        public ?float $puntoRugiada,
        public ?float $ventoVelocita,
        /** Direzione come punto cardinale (N, NE, …) se il dato è in gradi, altrimenti il testo salvato. */
        public ?string $ventoDirezione,
        /** Vecchio campo wrun: raffica degli ultimi 10 minuti (WeatherLink v2) o vento medio. */
        public ?float $ventoRaffica,
        public ?float $ventoRafficaMax,
        public ?string $ventoRafficaMaxDirezione,
        public ?float $windChill,
        public ?float $heatIndex,
        public ?float $pressione,
        public ?float $pioggia,
        public ?float $intensitaPioggia,
        public ?float $uv = null,
        public ?float $radiazioneSolare = null,
    ) {}
}
