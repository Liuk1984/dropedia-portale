<?php

namespace App\Dati;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Legge ultima osservazione e riepilogo del giorno di una stazione dal DB dropediarete,
 * scegliendo la tabella in base al tipo di collegamento (TipoSorgente).
 *
 * Riproduce la logica di StazioneDropedia::getLastObservation*, getDayRiepilogueFast* del vecchio portale.
 * Differenza voluta: per WeatherLink v2 massima, minima e raffica del giorno sono calcolate sulla sola
 * stazione richiesta (il vecchio codice non filtrava per stazione: vedi Documentazione/06).
 *
 * I nomi delle tabelle hanno le maiuscole del vecchio codice, che funziona sul MySQL di produzione (Linux).
 */
final class SorgenteDati
{
    /**
     * Limiti dei valori plausibili nei riepiloghi delle stazioni classiche (colonne di DatiStazioniDrop).
     * Nel DB ci sono letture come -90 (dato mancante), 1745 °C o 6,7 hPa che il vecchio portale contava.
     * La pressione parte da 500 hPa perché alcune stazioni la registrano non ridotta al livello del mare.
     */
    private const LIMITI_PLAUSIBILI = [
        'TAttu' => [-50, 60],
        'UR' => [1, 100],
        'Press' => [500, 1100],
        'DP' => [-60, 40],
        'WHighSpeed' => [0, 250],
        'WChill' => [-70, 60],
        'HI' => [-50, 75],
        'RainRate' => [0, 300],
        'Rain' => [0, 500],
    ];

    /** Righe più recenti (per inserimento) tra cui cercare l'ultima misura di qualità dell'aria. */
    private const RIGHE_RECENTI_QUALITA_ARIA = 50;

    /**
     * @param  bool  $calcoloDiretto  stazioni classiche: true = ultimo dato e riepiloghi calcolati da DatiStazioniDrop
     *                                (M5, nessun cron); false = tabelle ricalcolate dai vecchi cron UpdateLastObservations.php
     *                                e UpdateMonthYearObs.php (config('stazioni.calcolo_diretto'))
     */
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly bool $calcoloDiretto = true,
    ) {}

    public function ultimaOsservazione(int $idStazione, int $idTipoLink): ?Osservazione
    {
        return match (TipoSorgente::daIdTipoLink($idTipoLink)) {
            TipoSorgente::Classica => $this->ultimaClassica($idStazione),
            TipoSorgente::WeatherLinkV1 => $this->ultimaWeatherLinkV1($idStazione),
            TipoSorgente::WeatherLinkV2 => $this->ultimaWeatherLinkV2($idStazione),
        };
    }

    public function riepilogoGiorno(int $idStazione, int $idTipoLink): ?Riepilogo
    {
        return match (TipoSorgente::daIdTipoLink($idTipoLink)) {
            TipoSorgente::Classica => $this->riepilogoClassica($idStazione),
            TipoSorgente::WeatherLinkV1 => $this->riepilogoWeatherLinkV1($idStazione),
            TipoSorgente::WeatherLinkV2 => $this->riepilogoWeatherLinkV2($idStazione),
        };
    }

    /**
     * Riepilogo del mese o dell'anno in corso, come le vecchie pagine RiepilogoMensile/AnnualeDropedia.php:
     * per WeatherLink v2 (tipi 5 e 7) si aggrega dati_stazioni_wlink2 sul periodo che contiene $oggi;
     * per tutti gli altri tipi si leggono le tabelle ricalcolate dal cron UpdateMonthYearObs.php.
     */
    public function riepilogoPeriodo(int $idStazione, int $idTipoLink, Periodo $periodo, ?CarbonImmutable $oggi = null): ?Riepilogo
    {
        $oggi ??= CarbonImmutable::now();
        $tipo = TipoSorgente::daIdTipoLink($idTipoLink);
        if ($tipo === TipoSorgente::Classica && $this->calcoloDiretto) {
            return $this->aggregaClassica($idStazione, $idTipoLink, $periodo->inizio($oggi), $periodo->fine($oggi));
        }
        if ($tipo !== TipoSorgente::WeatherLinkV2) {
            return $this->periodoClassica($idStazione, $periodo);
        }

        return $this->aggregaWeatherLinkV2(
            $idStazione,
            $periodo->inizio($oggi)->getTimestamp(),
            $periodo->fine($oggi)->getTimestamp(),
            $periodo->colonnaPioggiaWeatherLink(),
        );
    }

    /**
     * Id delle stazioni che hanno almeno una misura di qualità dell'aria. Calcolarlo legge tutta la tabella,
     * quindi resta in cache un'ora: una stazione che comincia a misurare compare entro un'ora.
     *
     * @return list<int>
     */
    private function stazioniConQualitaAria(): array
    {
        return Cache::remember('dropedia.stazioni-qualita-aria', 3600, fn () => $this->db->table('dati_stazioni_qaria')
            ->distinct()->pluck('id_stazione')->map(fn ($id) => (int) $id)->values()->all());
    }

    /** Ultima misura di qualità dell'aria della stazione, se ne ha. */
    public function ultimaQualitaAria(int $idStazione): ?QualitaAria
    {
        // dati_stazioni_qaria (MyISAM, mezzo milione di righe in produzione) ha solo la chiave primaria:
        // cercare per stazione e ordinare per timestamp la leggeva tutta a ogni pagina (1,5 s).
        // Lo schema non si tocca: si esclude subito chi non ha misure, e per gli altri si guardano solo
        // le ultime righe inserite della stazione (lettura all'indietro sulla chiave primaria).
        if (! in_array($idStazione, $this->stazioniConQualitaAria(), true)) {
            return null;
        }
        $ultime = $this->db->table('dati_stazioni_qaria')
            ->where('id_stazione', $idStazione)
            ->orderByDesc('id')
            ->limit(self::RIGHE_RECENTI_QUALITA_ARIA);
        $r = $this->db->table($ultime, 'ultime')
            ->orderByDesc('timestamp')
            ->first();
        if ($r === null) {
            return null;
        }

        return new QualitaAria(
            dataOra: (int) $r->timestamp > 0 ? self::daTimestamp($r->timestamp) : null,
            pm1: self::numero($r->pm_1),
            pm25: self::numero($r->pm_2p5),
            pm10: self::numero($r->pm_10),
            aqi: self::numero($r->aqi_val),
            aqiDescrizione: self::testo($r->aqi_desc),
            aqiUnOra: self::numero($r->aqi_1_hour_val),
            aqiUnOraDescrizione: self::testo($r->aqi_1_hour_desc),
            aqiNowcast: self::numero($r->aqi_nowcast_val),
            aqiNowcastDescrizione: self::testo($r->aqi_nowcast_desc),
        );
    }

    /** Converte i gradi in punto cardinale con le soglie del vecchio codice; lascia com'è un testo non numerico. */
    public static function puntoCardinale(mixed $gradi): ?string
    {
        if ($gradi === null || $gradi === '') {
            return null;
        }
        if (! is_numeric($gradi)) {
            return (string) $gradi;
        }
        $g = (float) $gradi;

        return match (true) {
            $g < 0 => (string) $gradi,
            $g < 22.5 || $g >= 315 => 'N',
            $g < 67.5 => 'NE',
            $g < 112.5 => 'E',
            $g < 157.5 => 'SE',
            $g < 202.5 => 'S',
            $g < 247.5 => 'SW',
            $g < 292.5 => 'W',
            default => 'NW',
        };
    }

    // ---- Stazioni classiche ---------------------------------------------------------------

    private function ultimaClassica(int $idStazione): ?Osservazione
    {
        $r = UltimaRigaClassica::trova($this->db, $this->calcoloDiretto ? 'DatiStazioniDrop' : 'DropediaLastRedData', $idStazione);
        if ($r === null) {
            return null;
        }

        $dataOra = null;
        if ($r->data !== null) {
            $giorno = substr((string) $r->data, 0, 10);
            $dataOra = CarbonImmutable::parse($giorno.' '.($r->ora ?? '00:00:00'));
        }

        return new Osservazione(
            idStazione: $idStazione,
            sorgente: TipoSorgente::Classica,
            dataOra: $dataOra,
            temperatura: self::numero($r->TAttu),
            temperaturaMax: self::numero($r->TMax),
            temperaturaMin: self::numero($r->TMin ?? $r->Tmin ?? null), // TMin in DatiStazioniDrop, Tmin in DropediaLastRedData
            umidita: self::numero($r->UR),
            puntoRugiada: self::numero($r->DP),
            ventoVelocita: self::numero($r->WSpeed),
            ventoDirezione: self::puntoCardinale($r->WDirection),
            ventoRaffica: self::numero($r->WRun),
            ventoRafficaMax: self::numero($r->WHighSpeed),
            ventoRafficaMaxDirezione: self::testo($r->WHighDir),
            windChill: self::numero($r->WChill),
            heatIndex: self::numero($r->HI),
            pressione: self::numero($r->Press),
            pioggia: self::numero($r->Rain),
            intensitaPioggia: self::numero($r->RainRate),
        );
    }

    private function riepilogoClassica(int $idStazione): ?Riepilogo
    {
        if ($this->calcoloDiretto) {
            // Giorno dell'ultima misura ricevuta, come UpdateLastObservations.php
            $ultimo = $this->db->table('DatiStazioniDrop')->where('IdStazione', $idStazione)->max('data');
            if ($ultimo === null) {
                return null;
            }
            $giorno = CarbonImmutable::parse(substr((string) $ultimo, 0, 10));

            return $this->aggregaClassica($idStazione, null, $giorno->startOfDay(), $giorno->setTime(23, 59, 59));
        }

        $r = $this->db->table('riepilogogiornalierodropedia')->where('IdStazione', $idStazione)->first();
        if ($r === null) {
            return null;
        }

        return new Riepilogo(
            temperaturaMax: self::numero($r->TMax),
            temperaturaMin: self::numero($r->TMin),
            umiditaMax: self::numero($r->URMax),
            umiditaMin: self::numero($r->URMin),
            pressioneMax: self::numero($r->PMax),
            pressioneMin: self::numero($r->PMin),
            puntoRugiadaMax: self::numero($r->DPMax),
            puntoRugiadaMin: self::numero($r->DPMIN),
            windChillMin: self::numero($r->WCMin),
            rafficaMax: self::numero($r->WRMax),
            intensitaPioggiaMax: self::numero($r->RRMax),
            heatIndexMax: self::numero($r->HIMax),
        );
    }

    // ---- WeatherLink v1 -------------------------------------------------------------------

    private function ultimaRigaWeatherLink(string $tabella, int $idStazione): ?object
    {
        return $this->db->table($tabella)
            ->where('id_stazione', $idStazione)
            ->orderByDesc('timestamp')
            ->first();
    }

    private function ultimaWeatherLinkV1(int $idStazione): ?Osservazione
    {
        $r = $this->ultimaRigaWeatherLink('dati_stazioni_wlink1', $idStazione);
        if ($r === null) {
            return null;
        }

        return new Osservazione(
            idStazione: $idStazione,
            sorgente: TipoSorgente::WeatherLinkV1,
            dataOra: self::daTimestamp($r->timestamp),
            temperatura: self::arrotonda($r->temp),
            temperaturaMax: self::arrotonda($r->temp_day_high),
            temperaturaMin: self::arrotonda($r->temp_day_low),
            umidita: self::numero($r->rh),
            puntoRugiada: self::arrotonda($r->dew),
            ventoVelocita: self::arrotonda($r->wind),
            ventoDirezione: self::puntoCardinale($r->wind_dir),
            ventoRaffica: self::arrotonda($r->wind),
            ventoRafficaMax: self::arrotonda($r->wind_day_high),
            ventoRafficaMaxDirezione: $r->wind_dir === null ? null : (string) (int) $r->wind_dir,
            windChill: self::arrotonda($r->windchill),
            heatIndex: self::arrotonda($r->hi),
            pressione: self::arrotonda($r->pressure),
            pioggia: self::arrotonda($r->rain_day_in),
            intensitaPioggia: self::arrotonda($r->rain_rate_in),
        );
    }

    private function riepilogoWeatherLinkV1(int $idStazione): ?Riepilogo
    {
        $r = $this->ultimaRigaWeatherLink('dati_stazioni_wlink1', $idStazione);
        if ($r === null) {
            return null;
        }

        return new Riepilogo(
            temperaturaMax: self::numero($r->temp_day_high),
            temperaturaMin: self::numero($r->temp_day_low),
            umiditaMax: self::numero($r->rh_day_high),
            umiditaMin: self::numero($r->rh_day_low),
            pressioneMax: self::numero($r->pressure_day_high),
            pressioneMin: self::numero($r->pressure_day_low),
            puntoRugiadaMax: self::numero($r->dew_day_high),
            puntoRugiadaMin: self::numero($r->dew_day_low),
            windChillMin: self::numero($r->windchill_day_low),
            rafficaMax: self::numero($r->wind_day_high),
            intensitaPioggiaMax: self::numero($r->rain_rate_day_high),
            heatIndexMax: self::numero($r->hi_day_high),
            pioggiaTotale: self::numero($r->rain_day_in),
        );
    }

    // ---- WeatherLink v2 -------------------------------------------------------------------

    private function ultimaWeatherLinkV2(int $idStazione): ?Osservazione
    {
        $r = $this->ultimaRigaWeatherLink('dati_stazioni_wlink2', $idStazione);
        if ($r === null) {
            return null;
        }
        $dataOra = self::daTimestamp($r->timestamp);

        // Estremi del giorno dell'ultima osservazione, solo per questa stazione (estremi inclusi, come nel vecchio codice)
        $e = $this->db->table('dati_stazioni_wlink2')
            ->where('id_stazione', $idStazione)
            ->whereBetween('timestamp', [$dataOra->startOfDay()->getTimestamp(), $dataOra->setTime(23, 59, 59)->getTimestamp()])
            ->selectRaw('MAX(temp) AS max_t, MIN(temp) AS min_t, MAX(w_speed_hi_10_min) AS w_max')
            ->first();

        return new Osservazione(
            idStazione: $idStazione,
            sorgente: TipoSorgente::WeatherLinkV2,
            dataOra: $dataOra,
            temperatura: self::arrotonda($r->temp),
            temperaturaMax: self::arrotonda($e?->max_t),
            temperaturaMin: self::arrotonda($e?->min_t),
            umidita: self::numero($r->ur),
            puntoRugiada: self::arrotonda($r->dew_point),
            ventoVelocita: self::arrotonda($r->w_speed_last),
            ventoDirezione: self::puntoCardinale($r->w_dir_last),
            ventoRaffica: self::arrotonda($r->w_speed_hi_10_min),
            ventoRafficaMax: self::arrotonda($e?->w_max),
            ventoRafficaMaxDirezione: $r->w_dir_last === null ? null : (string) (int) $r->w_dir_last,
            windChill: self::arrotonda($r->w_chill),
            heatIndex: self::arrotonda($r->heat_index),
            pressione: self::arrotonda($r->pressure),
            pioggia: self::arrotonda($r->rain_day),
            intensitaPioggia: self::arrotonda($r->rain_rate_last),
            uv: self::arrotonda($r->uv),
            radiazioneSolare: self::arrotonda($r->rad_sol),
        );
    }

    private function riepilogoWeatherLinkV2(int $idStazione): ?Riepilogo
    {
        $ultimo = $this->db->table('dati_stazioni_wlink2')->where('id_stazione', $idStazione)->max('timestamp');
        if ($ultimo === null) {
            return null;
        }
        $giorno = self::daTimestamp($ultimo);

        return $this->aggregaWeatherLinkV2(
            $idStazione,
            $giorno->startOfDay()->getTimestamp(),
            $giorno->setTime(23, 59, 59)->getTimestamp(),
            'rain_day',
        );
    }

    /**
     * Estremi di dati_stazioni_wlink2 tra due timestamp, estremi esclusi (come i vecchi get*RiepilogueFastApi2).
     * La pioggia totale è il massimo della colonna cumulata del periodo; se manca, la somma dei massimi
     * giornalieri di rain_day. Se il massimo dell'intensità a 15 minuti è 0, si usa l'ultima intensità.
     */
    private function aggregaWeatherLinkV2(int $idStazione, int $daTs, int $aTs, string $colonnaPioggia): ?Riepilogo
    {
        $base = $this->db->table('dati_stazioni_wlink2')
            ->where('id_stazione', $idStazione)
            ->where('timestamp', '>', $daTs)
            ->where('timestamp', '<', $aTs);

        $r = (clone $base)
            ->selectRaw("COUNT(*) AS righe, MAX(temp) AS TMax, MIN(temp) AS TMin, MAX(pressure) AS PMax, MIN(pressure) AS PMin,
                MAX(dew_point) AS DPMax, MIN(dew_point) AS DPMin, MAX(ur) AS URMax, MIN(ur) AS URMin,
                MAX(heat_index) AS HIMax, MAX(rain_rate_hi_15_min) AS RRMax, MAX(rain_rate_last) AS OtherRRMax,
                MIN(w_chill) AS WCMin, MAX(w_speed_hi_10_min) AS WRMax, MAX({$colonnaPioggia}) AS TotRain,
                MAX(uv) AS UVMax, MAX(rad_sol) AS RadSolMax")
            ->first();
        if ($r === null || (int) $r->righe === 0) {
            return null;
        }

        $intensita = self::numero($r->RRMax);
        if ((float) $intensita == 0.0) {
            $intensita = self::numero($r->OtherRRMax);
        }

        $pioggia = self::numero($r->TotRain);
        if ($pioggia === null) {
            $giornaliere = (clone $base)
                ->selectRaw('MAX(rain_day) AS pioggia, DATE(data_inserimento) AS giorno')
                ->groupByRaw('DATE(data_inserimento)');
            $pioggia = self::numero($this->db->table($giornaliere, 'g')->sum('pioggia'));
        }

        return new Riepilogo(
            temperaturaMax: self::numero($r->TMax),
            temperaturaMin: self::numero($r->TMin),
            umiditaMax: self::numero($r->URMax),
            umiditaMin: self::numero($r->URMin),
            pressioneMax: self::numero($r->PMax),
            pressioneMin: self::numero($r->PMin),
            puntoRugiadaMax: self::numero($r->DPMax),
            puntoRugiadaMin: self::numero($r->DPMin),
            windChillMin: self::numero($r->WCMin),
            rafficaMax: self::numero($r->WRMax),
            intensitaPioggiaMax: $intensita,
            heatIndexMax: self::numero($r->HIMax),
            pioggiaTotale: $pioggia,
            uvMax: self::numero($r->UVMax),
            radiazioneSolareMax: self::numero($r->RadSolMax),
        );
    }

    /**
     * Riepilogo di un periodo calcolato da DatiStazioniDrop, con le stesse regole di StazioneDropedia::getDayRiepilogue,
     * getMonthRiepilogue e getYearRiepilogue del vecchio portale. Pioggia (solo per mese e anno, $idTipoLink non null):
     * XML (1) e tipo 4 sommano il massimo di ogni giorno (il dato è cumulato), TXT (2 e 3) sommano tutte le misure.
     * Differenze volute: i campi vuoti non contano come zero (il vecchio CAST('' AS DECIMAL) dava 0) e i valori
     * fuori da LIMITI_PLAUSIBILI non contano.
     */
    private function aggregaClassica(int $idStazione, ?int $idTipoLink, CarbonImmutable $da, CarbonImmutable $a): ?Riepilogo
    {
        $periodo = fn () => $this->db->table('DatiStazioniDrop')
            ->where('IdStazione', $idStazione)
            ->whereBetween('data', [$da->format('Y-m-d H:i:s'), $a->format('Y-m-d H:i:s')]);
        // Valori fuori da questi limiti sono errori del sensore o codici di "dato mancante" (per esempio -90): non contano
        $d = function (string $colonna, int $decimali = 1): string {
            $v = "CAST(NULLIF(TRIM({$colonna}), '') AS DECIMAL(7,{$decimali}))";
            [$min, $max] = self::LIMITI_PLAUSIBILI[$colonna] ?? [-100000, 100000];

            return "(CASE WHEN {$v} BETWEEN {$min} AND {$max} THEN {$v} END)";
        };

        $r = $periodo()->selectRaw('COUNT(*) AS righe, '
            .'MAX('.$d('TAttu').') AS TMax, MIN('.$d('TAttu').') AS TMin, MAX('.$d('Press').') AS PMax, MIN('.$d('Press').') AS PMin, '
            .'MAX('.$d('DP').') AS DPMax, MIN('.$d('DP').') AS DPMin, MAX('.$d('WHighSpeed').') AS WRMax, MIN('.$d('WChill').') AS WCMin, '
            .'MAX('.$d('RainRate').') AS RRMax, MAX('.$d('HI').') AS HIMax, MAX('.$d('UR').') AS URMax, MIN('.$d('UR').') AS URMin')
            ->first();
        if ($r === null || (int) $r->righe === 0) {
            return null;
        }

        $pioggia = null;
        if (in_array($idTipoLink, [1, 4], true)) {
            $giornaliere = $periodo()->selectRaw('MAX('.$d('Rain', 2).') AS pioggia')->groupBy('data');
            $pioggia = self::numero($this->db->table($giornaliere, 'g')->sum('pioggia'));
        } elseif (in_array($idTipoLink, [2, 3], true)) {
            $pioggia = self::numero($periodo()->sum($this->db->raw($d('Rain', 2))));
        }

        return new Riepilogo(
            temperaturaMax: self::numero($r->TMax),
            temperaturaMin: self::numero($r->TMin),
            umiditaMax: self::numero($r->URMax),
            umiditaMin: self::numero($r->URMin),
            pressioneMax: self::numero($r->PMax),
            pressioneMin: self::numero($r->PMin),
            puntoRugiadaMax: self::numero($r->DPMax),
            puntoRugiadaMin: self::numero($r->DPMin),
            windChillMin: self::numero($r->WCMin),
            rafficaMax: self::numero($r->WRMax),
            intensitaPioggiaMax: self::numero($r->RRMax),
            heatIndexMax: self::numero($r->HIMax),
            pioggiaTotale: $pioggia === null ? null : round($pioggia, 1),
        );
    }

    /** Riepilogo del periodo dalle tabelle ricalcolate dal cron (stazioni classiche e WeatherLink v1). */
    private function periodoClassica(int $idStazione, Periodo $periodo): ?Riepilogo
    {
        $r = $this->db->table($periodo->tabellaClassica())->where('IdStazione', $idStazione)->first();
        if ($r === null) {
            return null;
        }

        return new Riepilogo(
            temperaturaMax: self::numero($r->TMax),
            temperaturaMin: self::numero($r->TMin),
            umiditaMax: self::numero($r->URMax),
            umiditaMin: self::numero($r->URMin),
            pressioneMax: self::numero($r->PMax),
            pressioneMin: self::numero($r->PMin),
            puntoRugiadaMax: self::numero($r->DPMax),
            puntoRugiadaMin: self::numero($r->DPMIN),
            windChillMin: self::numero($r->WCMin),
            rafficaMax: self::numero($r->WRMax),
            intensitaPioggiaMax: self::numero($r->RRMax),
            heatIndexMax: self::numero($r->HIMax),
            pioggiaTotale: self::numero($r->totRain),
        );
    }

    // ---- Conversioni ----------------------------------------------------------------------

    /** Numero da un campo del DB (anche varchar con la virgola); null se vuoto o non numerico. */
    private static function numero(mixed $v): ?float
    {
        if ($v === null) {
            return null;
        }
        $s = str_replace(',', '.', trim((string) $v));

        return is_numeric($s) ? (float) $s : null;
    }

    /** Come round(floatval($v), 1) del vecchio codice, ma con null per i dati mancanti. */
    private static function arrotonda(mixed $v): ?float
    {
        $n = self::numero($v);

        return $n === null ? null : round($n, 1);
    }

    private static function testo(mixed $v): ?string
    {
        return $v === null || trim((string) $v) === '' ? null : trim((string) $v);
    }

    private static function daTimestamp(mixed $timestamp): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp((int) $timestamp, date_default_timezone_get());
    }
}
