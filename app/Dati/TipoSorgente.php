<?php

namespace App\Dati;

/**
 * Da dove arrivano i dati di una stazione, in base a StazioniDropedia.IdTipoLink.
 *
 * È la regola usata dalle pagine pubbliche /stazioni/<nome>/ del vecchio portale.
 */
enum TipoSorgente: string
{
    /** DropediaLastRedData e riepilogogiornalierodropedia, ricalcolate da UpdateLastObservations su DatiStazioniDrop (parserTest.jar). */
    case Classica = 'classica';

    /** dati_stazioni_wlink1: API WeatherLink v1, ferma ad aprile 2022. */
    case WeatherLinkV1 = 'wlink1';

    /** dati_stazioni_wlink2: API WeatherLink v2 (ParserAPI2.jar). */
    case WeatherLinkV2 = 'wlink2';

    public static function daIdTipoLink(int $idTipoLink): self
    {
        return match ($idTipoLink) {
            5, 7 => self::WeatherLinkV2,
            6 => self::WeatherLinkV1,
            default => self::Classica,
        };
    }
}
