<?php

namespace App\Dati;

/**
 * Massimi e minimi della giornata, con gli stessi campi della vecchia classe riepilogativi.
 */
final readonly class Riepilogo
{
    public function __construct(
        public ?float $temperaturaMax,
        public ?float $temperaturaMin,
        public ?float $umiditaMax,
        public ?float $umiditaMin,
        public ?float $pressioneMax,
        public ?float $pressioneMin,
        public ?float $puntoRugiadaMax,
        public ?float $puntoRugiadaMin,
        public ?float $windChillMin,
        /** Vecchio campo wrunmax: raffica massima. */
        public ?float $rafficaMax,
        public ?float $intensitaPioggiaMax,
        public ?float $heatIndexMax,
        /** Non disponibile per le stazioni classiche (la vecchia pagina non la mostra). */
        public ?float $pioggiaTotale = null,
        public ?float $uvMax = null,
        public ?float $radiazioneSolareMax = null,
    ) {}
}
