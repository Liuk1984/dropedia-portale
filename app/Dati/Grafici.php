<?php

namespace App\Dati;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

/**
 * Serie per la pagina dei grafici, come le vecchie callback GetGraphDataDropediaV2.php (WeatherLink v2)
 * e GetGraphDataDropedia.php (tutti gli altri tipi).
 *
 * Differenza voluta: il periodo finisce all'ultimo dato della stazione e non all'ora attuale, così una
 * stazione ferma mostra i suoi ultimi giorni invece di grafici vuoti (le date sull'asse dicono di quando sono).
 *
 * Ogni punto è [millisecondi Unix, valore], il formato dell'asse temporale di ECharts.
 */
final class Grafici
{
    /** Giorni mostrati di solito. */
    public const GIORNI = 2;

    /** Mesi dei grafici giornalieri (pioggia e raffica) delle stazioni classiche. */
    public const MESI_GIORNALIERI = 2;

    /** Gradi dei punti cardinali usati dalle stazioni classiche (come il vecchio codice). */
    private const GRADI = [
        'N' => 0, 'NNE' => 22.5, 'NE' => 45, 'ENE' => 67.5, 'E' => 90, 'ESE' => 112.5, 'SE' => 135, 'SSE' => 157.5,
        'S' => 180, 'SSW' => 202.5, 'SW' => 225, 'WSW' => 247.5, 'W' => 270, 'WNW' => 292.5, 'NW' => 315, 'NNW' => 337.5,
    ];

    /** @param  array<int, int>  $giorniPerStazione  giorni diversi dal solito per alcune stazioni */
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly array $giorniPerStazione = [],
    ) {}

    /**
     * @return array{da: ?CarbonImmutable, a: ?CarbonImmutable, grafici: list<array{id: string, titolo: string, unita: string, tipo: string, punti: list<array{0: int, 1: float}>}>}
     */
    public function perStazione(int $idStazione, int $idTipoLink): array
    {
        $giorni = $this->giorniPerStazione[$idStazione] ?? self::GIORNI;

        return TipoSorgente::daIdTipoLink($idTipoLink) === TipoSorgente::WeatherLinkV2
            ? $this->weatherLinkV2($idStazione, $giorni)
            : $this->classica($idStazione, $idTipoLink, $giorni);
    }

    // ---- WeatherLink v2 -------------------------------------------------------------------

    /** @return array{da: ?CarbonImmutable, a: ?CarbonImmutable, grafici: list<array{id: string, titolo: string, unita: string, tipo: string, punti: list<array{0: int, 1: float}>}>} */
    private function weatherLinkV2(int $idStazione, int $giorni): array
    {
        $ultimo = $this->db->table('dati_stazioni_wlink2')->where('id_stazione', $idStazione)->max('timestamp');
        if ($ultimo === null) {
            return ['da' => null, 'a' => null, 'grafici' => []];
        }
        $a = CarbonImmutable::createFromTimestamp((int) $ultimo, date_default_timezone_get());
        $da = $a->subDays($giorni);

        $righe = $this->db->table('dati_stazioni_wlink2')
            ->where('id_stazione', $idStazione)
            ->whereBetween('timestamp', [$da->getTimestamp(), $a->getTimestamp()])
            ->orderBy('timestamp')->orderBy('id')
            ->get();

        $serie = array_fill_keys(['temperatura', 'umidita', 'vento', 'raffica', 'direzione', 'pressione',
            'pioggia', 'intensita', 'windChill', 'heatIndex'], []);
        $visti = [];
        $pioggiaPrecedente = null;

        foreach ($righe as $r) {
            // Il parser ripete la stessa misura a ogni giro: si tiene la prima
            if (isset($visti[$r->timestamp])) {
                continue;
            }
            $visti[$r->timestamp] = true;
            $ms = (int) $r->timestamp * 1000;

            self::aggiungi($serie['temperatura'], $ms, $r->temp);
            self::aggiungi($serie['umidita'], $ms, $r->ur);
            self::aggiungi($serie['vento'], $ms, $r->w_speed_last);
            self::aggiungi($serie['raffica'], $ms, $r->w_speed_hi_10_min);
            if (self::calmo($r->w_speed_last) === false) {
                self::aggiungi($serie['direzione'], $ms, $r->w_dir_last);
            }
            self::aggiungi($serie['pressione'], $ms, $r->pressure);
            self::aggiungi($serie['intensita'], $ms, $r->rain_rate_last);
            self::aggiungi($serie['windChill'], $ms, $r->w_chill);
            self::aggiungi($serie['heatIndex'], $ms, $r->heat_index);

            // Pioggia caduta in ogni intervallo: differenza del cumulato del giorno, che a mezzanotte riparte da 0
            if ($r->rain_day !== null) {
                $cumulato = (float) $r->rain_day;
                if ($pioggiaPrecedente !== null) {
                    $caduta = $cumulato >= $pioggiaPrecedente ? $cumulato - $pioggiaPrecedente : $cumulato;
                    $serie['pioggia'][] = [$ms, round($caduta, 2)];
                }
                $pioggiaPrecedente = $cumulato;
            }
        }

        return ['da' => $da, 'a' => $a, 'grafici' => array_values(array_filter([
            self::grafico('temperatura', 'Temperatura', '°C', $serie['temperatura']),
            self::grafico('umidita', 'Umidità', '%', $serie['umidita']),
            self::grafico('vento', 'Velocità del vento', 'km/h', $serie['vento']),
            self::grafico('raffica', 'Raffica massima (10 minuti)', 'km/h', $serie['raffica']),
            self::grafico('direzione', 'Direzione del vento', '°', $serie['direzione'], 'direzione'),
            self::grafico('pressione', 'Pressione', 'hPa', $serie['pressione']),
            self::grafico('pioggia', 'Pioggia', 'mm', $serie['pioggia'], 'barre'),
            self::grafico('intensita', 'Intensità di pioggia', 'mm/h', $serie['intensita']),
            self::grafico('windChill', 'Wind chill', '°C', $serie['windChill']),
            self::grafico('heatIndex', 'Indice di calore', '°C', $serie['heatIndex']),
        ]))];
    }

    // ---- Stazioni classiche ---------------------------------------------------------------

    /** @return array{da: ?CarbonImmutable, a: ?CarbonImmutable, grafici: list<array{id: string, titolo: string, unita: string, tipo: string, punti: list<array{0: int, 1: float}>}>} */
    private function classica(int $idStazione, int $idTipoLink, int $giorni): array
    {
        $ultimo = $this->db->table('DatiStazioniDrop')
            ->where('IdStazione', $idStazione)
            ->orderByDesc('data')->orderByDesc('ora')
            ->first(['data', 'ora']);
        if ($ultimo === null || $ultimo->data === null) {
            return ['da' => null, 'a' => null, 'grafici' => []];
        }
        $a = self::dataOra($ultimo->data, $ultimo->ora);
        $da = $a->subDays($giorni);

        $righe = $this->db->table('DatiStazioniDrop')
            ->where('IdStazione', $idStazione)
            ->where('data', '>=', $da->toDateString())
            ->orderBy('data')->orderBy('ora')
            ->get();

        $serie = array_fill_keys(['temperatura', 'umidita', 'vento', 'direzione', 'pressione', 'intensita',
            'windChill', 'heatIndex'], []);
        foreach ($righe as $r) {
            $quando = self::dataOra($r->data, $r->ora);
            if ($quando->lessThan($da)) {
                continue;
            }
            $ms = $quando->getTimestamp() * 1000;
            self::aggiungi($serie['temperatura'], $ms, $r->TAttu);
            self::aggiungi($serie['umidita'], $ms, $r->UR);
            self::aggiungi($serie['vento'], $ms, $r->WSpeed);
            if (self::calmo($r->WSpeed) === false) {
                self::aggiungi($serie['direzione'], $ms, self::gradi($r->WDirection));
            }
            self::aggiungi($serie['pressione'], $ms, $r->Press);
            self::aggiungi($serie['intensita'], $ms, $r->RainRate);
            self::aggiungi($serie['windChill'], $ms, $r->WChill);
            self::aggiungi($serie['heatIndex'], $ms, $r->HI);
        }

        // Grafici giornalieri degli ultimi due mesi: pioggia (XML: cumulato, MAX; TXT: per intervallo, SUM) e raffica
        $dalGiorno = $a->subMonths(self::MESI_GIORNALIERI)->toDateString();
        $aggregaPioggia = match ($idTipoLink) {
            1 => 'MAX',
            2, 3 => 'SUM',
            default => null,
        };
        $giornalieri = $this->db->table('DatiStazioniDrop')
            ->where('IdStazione', $idStazione)
            ->where('data', '>', $dalGiorno)
            ->groupBy('data')->orderBy('data')
            ->selectRaw('data, MAX(CAST(WHighSpeed AS DECIMAL(6,2))) AS raffica'
                .($aggregaPioggia ? ", {$aggregaPioggia}(CAST(Rain AS DECIMAL(7,2))) AS pioggia" : ''))
            ->get();
        $pioggia = [];
        $raffica = [];
        foreach ($giornalieri as $g) {
            $ms = self::dataOra($g->data, null)->getTimestamp() * 1000;
            self::aggiungi($raffica, $ms, $g->raffica);
            if ($aggregaPioggia !== null) {
                self::aggiungi($pioggia, $ms, $g->pioggia);
            }
        }

        return ['da' => $da, 'a' => $a, 'grafici' => array_values(array_filter([
            self::grafico('temperatura', 'Temperatura', '°C', $serie['temperatura']),
            self::grafico('umidita', 'Umidità', '%', $serie['umidita']),
            self::grafico('vento', 'Velocità del vento', 'km/h', $serie['vento']),
            self::grafico('raffica', 'Raffica massima giornaliera (ultimi 2 mesi)', 'km/h', $raffica, 'barre-giorno'),
            self::grafico('direzione', 'Direzione del vento', '°', $serie['direzione'], 'direzione'),
            self::grafico('pressione', 'Pressione', 'hPa', $serie['pressione']),
            self::grafico('pioggia', 'Pioggia giornaliera (ultimi 2 mesi)', 'mm', $pioggia, 'barre-giorno'),
            self::grafico('intensita', 'Intensità di pioggia', 'mm/h', $serie['intensita']),
            self::grafico('windChill', 'Wind chill', '°C', $serie['windChill']),
            self::grafico('heatIndex', 'Indice di calore', '°C', $serie['heatIndex']),
        ]))];
    }

    // ---- Supporto -------------------------------------------------------------------------

    /**
     * @param  list<array{0: int, 1: float}>  $punti
     * @return array{id: string, titolo: string, unita: string, tipo: string, punti: list<array{0: int, 1: float}>}|null
     */
    private static function grafico(string $id, string $titolo, string $unita, array $punti, string $tipo = 'linea'): ?array
    {
        return $punti === [] ? null : ['id' => $id, 'titolo' => $titolo, 'unita' => $unita, 'tipo' => $tipo, 'punti' => $punti];
    }

    /** @param  list<array{0: int, 1: float}>  $serie */
    private static function aggiungi(array &$serie, int $ms, mixed $valore): void
    {
        if ($valore === null) {
            return;
        }
        $s = str_replace(',', '.', trim((string) $valore));
        if (is_numeric($s)) {
            $serie[] = [$ms, round((float) $s, 2)];
        }
    }

    /**
     * Vento calmo (velocità 0): la direzione non ha senso e non si disegna, altrimenti finirebbe tutta su "N".
     * Se la velocità manca o non è un numero si disegna la direzione (null = non si sa).
     */
    private static function calmo(mixed $velocita): ?bool
    {
        $s = str_replace(',', '.', trim((string) $velocita));

        return is_numeric($s) ? (float) $s <= 0.0 : null;
    }

    private static function gradi(mixed $direzione): ?float
    {
        if ($direzione === null || trim((string) $direzione) === '') {
            return null;
        }
        if (is_numeric($direzione)) {
            return (float) $direzione;
        }

        return self::GRADI[strtoupper(trim((string) $direzione))] ?? null;
    }

    private static function dataOra(mixed $data, mixed $ora): CarbonImmutable
    {
        return CarbonImmutable::parse(substr((string) $data, 0, 10).' '.($ora ?: '00:00:00'));
    }
}
