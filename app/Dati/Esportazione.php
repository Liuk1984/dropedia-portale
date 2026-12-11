<?php

namespace App\Dati;

use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Database\ConnectionInterface;

/**
 * Dati di una stazione su un periodo, per l'esportazione in Excel dal pannello.
 *
 * Al posto dei vecchi Callbacks/createExcelData.php e createExcelDataRiepilogue.php, che leggevano solo
 * DatiStazioniDrop: qui anche le stazioni WeatherLink v2 (tipi 5 e 7). Le righe ripetute dal parser
 * WeatherLink v2 si contano una volta, come nei grafici.
 */
class Esportazione
{
    /** Periodo massimo esportabile in una volta. */
    public const GIORNI_MASSIMI = 366;

    public function __construct(private readonly ConnectionInterface $db) {}

    /**
     * Intestazione delle colonne delle misure.
     *
     * @return list<string>
     */
    public function intestazioneMisure(int $idTipoLink): array
    {
        return ['Data', 'Ora', 'Temperatura (°C)', 'Umidità (%)', 'Punto di rugiada (°C)', 'Vento (km/h)', 'Direzione del vento',
            'Raffica (km/h)', 'Wind chill (°C)', 'Indice di calore (°C)', 'Pressione (hPa)', $this->etichettaPioggia($idTipoLink),
            'Intensità di pioggia (mm/h)', 'Radiazione solare (W/m²)'];
    }

    public function etichettaPioggia(int $idTipoLink): string
    {
        return in_array($idTipoLink, [2, 3], true) ? 'Pioggia nell\'intervallo (mm)' : 'Pioggia dall\'inizio del giorno (mm)';
    }

    /**
     * Misure una per riga, in ordine di tempo.
     *
     * @return Generator<int, list<string|float|null>>
     */
    public function misure(int $idStazione, int $idTipoLink, CarbonImmutable $da, CarbonImmutable $a): Generator
    {
        foreach ($this->osservazioni($idStazione, $idTipoLink, $da, $a) as $o) {
            yield [$o['quando']->format('d/m/Y'), $o['quando']->format('H:i'), $o['temperatura'], $o['umidita'], $o['rugiada'],
                $o['vento'], $o['direzione'], $o['raffica'], $o['windChill'], $o['heatIndex'], $o['pressione'], $o['pioggia'],
                $o['intensita'], $o['radiazione']];
        }
    }

    /** @return list<string> */
    public function intestazioneGiorni(): array
    {
        return ['Data', 'Temperatura minima (°C)', 'Temperatura massima (°C)', 'Umidità minima (%)', 'Umidità massima (%)',
            'Raffica massima (km/h)', 'Pressione minima (hPa)', 'Pressione massima (hPa)', 'Pioggia del giorno (mm)',
            'Intensità massima (mm/h)', 'Misure ricevute'];
    }

    /**
     * Un riepilogo per giorno: minimi, massimi e pioggia totale.
     *
     * @return Generator<int, list<string|float|int|null>>
     */
    public function giorni(int $idStazione, int $idTipoLink, CarbonImmutable $da, CarbonImmutable $a): Generator
    {
        $sommaPioggia = in_array($idTipoLink, [2, 3], true);
        $giorno = null;
        $g = [];

        foreach ($this->osservazioni($idStazione, $idTipoLink, $da, $a) as $o) {
            $oggi = $o['quando']->toDateString();
            if ($oggi !== $giorno) {
                if ($giorno !== null) {
                    yield $this->rigaGiorno($giorno, $g);
                }
                $giorno = $oggi;
                $g = ['tmin' => null, 'tmax' => null, 'umin' => null, 'umax' => null, 'raffica' => null, 'pmin' => null,
                    'pmax' => null, 'pioggia' => null, 'intensita' => null, 'misure' => 0];
            }
            $g['misure']++;
            $g['tmin'] = self::min($g['tmin'], $o['temperatura']);
            $g['tmax'] = self::max($g['tmax'], $o['temperatura']);
            $g['umin'] = self::min($g['umin'], $o['umidita']);
            $g['umax'] = self::max($g['umax'], $o['umidita']);
            $g['raffica'] = self::max($g['raffica'], $o['raffica'] ?? $o['vento']);
            $g['pmin'] = self::min($g['pmin'], $o['pressione']);
            $g['pmax'] = self::max($g['pmax'], $o['pressione']);
            $g['intensita'] = self::max($g['intensita'], $o['intensita']);
            if ($o['pioggia'] !== null) {
                // TXT: pioggia per intervallo, si somma; XML e WeatherLink v2: cumulato del giorno, vale il massimo
                $g['pioggia'] = $sommaPioggia ? round(($g['pioggia'] ?? 0) + $o['pioggia'], 2) : self::max($g['pioggia'], $o['pioggia']);
            }
        }

        if ($giorno !== null) {
            yield $this->rigaGiorno($giorno, $g);
        }
    }

    /**
     * @param  array<string, float|int|null>  $g
     * @return list<string|float|int|null>
     */
    private function rigaGiorno(string $giorno, array $g): array
    {
        return [CarbonImmutable::parse($giorno)->format('d/m/Y'), $g['tmin'], $g['tmax'], $g['umin'], $g['umax'], $g['raffica'],
            $g['pmin'], $g['pmax'], $g['pioggia'], $g['intensita'], $g['misure']];
    }

    /**
     * Osservazioni normalizzate, lette a blocchi per non caricare un anno intero in memoria.
     *
     * @return Generator<int, array{quando: CarbonImmutable, temperatura: ?float, umidita: ?float, rugiada: ?float, vento: ?float,
     *     direzione: string|float|null, raffica: ?float, windChill: ?float, heatIndex: ?float, pressione: ?float, pioggia: ?float,
     *     intensita: ?float, radiazione: ?float}>
     */
    private function osservazioni(int $idStazione, int $idTipoLink, CarbonImmutable $da, CarbonImmutable $a): Generator
    {
        $da = $da->startOfDay();
        $a = $a->endOfDay();

        if (TipoSorgente::daIdTipoLink($idTipoLink) === TipoSorgente::WeatherLinkV2) {
            $ultimo = null;
            $righe = $this->db->table('dati_stazioni_wlink2')
                ->where('id_stazione', $idStazione)
                ->whereBetween('timestamp', [$da->getTimestamp(), $a->getTimestamp()])
                ->orderBy('timestamp')->orderBy('id')
                ->lazy(2000);
            foreach ($righe as $r) {
                if ((int) $r->timestamp === $ultimo) {
                    continue; // riga ripetuta dal parser
                }
                $ultimo = (int) $r->timestamp;
                yield [
                    'quando' => CarbonImmutable::createFromTimestamp((int) $r->timestamp, date_default_timezone_get()),
                    'temperatura' => self::num($r->temp), 'umidita' => self::num($r->ur), 'rugiada' => self::num($r->dew_point),
                    'vento' => self::num($r->w_speed_last), 'direzione' => self::num($r->w_dir_last),
                    'raffica' => self::num($r->w_speed_hi_10_min), 'windChill' => self::num($r->w_chill),
                    'heatIndex' => self::num($r->heat_index), 'pressione' => self::num($r->pressure), 'pioggia' => self::num($r->rain_day),
                    'intensita' => self::num($r->rain_rate_last), 'radiazione' => self::num($r->rad_sol),
                ];
            }

            return;
        }

        // Un giorno alla volta, in ordine di data e ora: poche migliaia di righe per volta anche su un anno intero
        for ($giorno = $da; $giorno->lessThanOrEqualTo($a); $giorno = $giorno->addDay()) {
            $righe = $this->db->table('DatiStazioniDrop')
                ->where('IdStazione', $idStazione)
                ->whereBetween('data', [$giorno->toDateString(), $giorno->toDateString().' 23:59:59'])
                ->orderBy('ora')->orderBy('IdDato')
                ->get();
            foreach ($righe as $r) {
                $direzione = trim((string) $r->WDirection);
                yield [
                    'quando' => CarbonImmutable::parse(substr((string) $r->data, 0, 10).' '.($r->ora ?: '00:00:00')),
                    'temperatura' => self::num($r->TAttu), 'umidita' => self::num($r->UR), 'rugiada' => self::num($r->DP),
                    'vento' => self::num($r->WSpeed), 'direzione' => $direzione === '' ? null : (is_numeric($direzione) ? (float) $direzione : $direzione),
                    'raffica' => self::num($r->WHighSpeed), 'windChill' => self::num($r->WChill), 'heatIndex' => self::num($r->HI),
                    'pressione' => self::num($r->Press), 'pioggia' => self::num($r->Rain), 'intensita' => self::num($r->RainRate),
                    'radiazione' => self::num($r->rad_sol),
                ];
            }
        }
    }

    private static function num(mixed $valore): ?float
    {
        if ($valore === null || $valore === '' || ! is_numeric(str_replace(',', '.', (string) $valore))) {
            return null;
        }

        return round((float) str_replace(',', '.', (string) $valore), 2);
    }

    private static function min(?float $attuale, ?float $nuovo): ?float
    {
        return $nuovo === null ? $attuale : ($attuale === null ? $nuovo : min($attuale, $nuovo));
    }

    private static function max(?float $attuale, ?float $nuovo): ?float
    {
        return $nuovo === null ? $attuale : ($attuale === null ? $nuovo : max($attuale, $nuovo));
    }
}
