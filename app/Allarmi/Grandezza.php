<?php

namespace App\Allarmi;

use App\Dati\Osservazione;
use App\Dati\TipoSorgente;
use Filament\Support\Contracts\HasLabel;

/** Grandezza misurata che una regola di allarme controlla nell'ultima osservazione della stazione. */
enum Grandezza: string implements HasLabel
{
    case Raffica = 'raffica';
    case Temperatura = 'temperatura';
    case IntensitaPioggia = 'intensita_pioggia';
    case Pioggia = 'pioggia';

    public function getLabel(): string
    {
        return match ($this) {
            self::Raffica => 'Raffica di vento (km/h)',
            self::Temperatura => 'Temperatura (°C)',
            self::IntensitaPioggia => 'Intensità di pioggia (mm/h)',
            self::Pioggia => 'Pioggia (mm, come la manda la stazione)',
        };
    }

    public function unita(): string
    {
        return match ($this) {
            self::Raffica => 'km/h',
            self::Temperatura => '°C',
            self::IntensitaPioggia => 'mm/h',
            self::Pioggia => 'mm',
        };
    }

    /**
     * Valore nell'osservazione. Raffica: per le stazioni classiche WHighSpeed dell'ultimo intervallo (come
     * SendAlarmSmsSeregno.php), per WeatherLink la raffica massima degli ultimi 10 minuti.
     */
    public function valore(Osservazione $o): ?float
    {
        return match ($this) {
            self::Raffica => $o->sorgente === TipoSorgente::Classica ? $o->ventoRafficaMax : $o->ventoRaffica,
            self::Temperatura => $o->temperatura,
            self::IntensitaPioggia => $o->intensitaPioggia,
            self::Pioggia => $o->pioggia,
        };
    }
}
