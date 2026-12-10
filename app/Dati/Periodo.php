<?php

namespace App\Dati;

use Carbon\CarbonImmutable;

/** Periodo dei riepiloghi: mese o anno in corso. */
enum Periodo: string
{
    case Mese = 'mese';
    case Anno = 'anno';

    public function inizio(CarbonImmutable $giorno): CarbonImmutable
    {
        return $this === self::Mese ? $giorno->startOfMonth() : $giorno->startOfYear();
    }

    /** Ultimo secondo del periodo (23:59:59 dell'ultimo giorno). */
    public function fine(CarbonImmutable $giorno): CarbonImmutable
    {
        $ultimo = $this === self::Mese ? $giorno->endOfMonth() : $giorno->endOfYear();

        return $ultimo->setTime(23, 59, 59);
    }

    /** Tabella del vecchio portale con il riepilogo del periodo in corso (stazioni classiche). */
    public function tabellaClassica(): string
    {
        return $this === self::Mese ? 'dropediacurrentmonthriepilogue' : 'dropediacurrentyearriepilogue';
    }

    /** Colonna di dati_stazioni_wlink2 con la pioggia cumulata del periodo. */
    public function colonnaPioggiaWeatherLink(): string
    {
        return $this === self::Mese ? 'rain_month' : 'rain_year';
    }

    /** Descrizione per le pagine: "dicembre 2026" o "2026". */
    public function descrizione(CarbonImmutable $giorno): string
    {
        return $this === self::Mese
            ? $giorno->locale('it')->translatedFormat('F Y')
            : $giorno->format('Y');
    }
}
