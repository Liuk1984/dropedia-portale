<?php

namespace App\Monitoraggio;

use App\Dati\SorgenteDati;
use App\Models\Anagrafica\Stazione;
use App\Models\StatoStazione;
use Carbon\CarbonImmutable;

/**
 * Trova le stazioni in servizio che hanno smesso di trasmettere e quelle che sono ripartite.
 *
 * Si avvisa solo quando lo stato cambia, non a ogni controllo. Al primo controllo (nessuno stato salvato)
 * le stazioni già ferme vengono solo registrate, senza avviso: molte sono ferme da anni.
 * Escluse: le dismesse e i tipi di collegamento che il portale non legge (4, -2) o non più attivi (6).
 */
class StazioniFerme
{
    public const TIPI_ESCLUSI = [4, 6, -2];

    public function __construct(
        private readonly SorgenteDati $sorgente,
        private readonly int $oreSenzaDati,
    ) {}

    /**
     * @return array{nuoveFerme: list<array{nome: string, id: int, ultimo: ?CarbonImmutable}>, ripartite: list<array{nome: string, id: int, ultimo: ?CarbonImmutable, ferma_dal: ?CarbonImmutable}>, primoControllo: bool}
     */
    public function controlla(?CarbonImmutable $adesso = null): array
    {
        $adesso ??= CarbonImmutable::now();
        $primoControllo = ! StatoStazione::query()->exists();
        $nuoveFerme = [];
        $ripartite = [];

        $stazioni = Stazione::query()->where('Dismessa', false)->whereNotIn('IdTipoLink', self::TIPI_ESCLUSI)->orderBy('Nome')->get();
        foreach ($stazioni as $s) {
            $ultimo = $this->sorgente->ultimaOsservazione($s->Id, $s->IdTipoLink)?->dataOra;
            $ferma = $ultimo === null || $ultimo->lessThan($adesso->subHours($this->oreSenzaDati));
            $stato = StatoStazione::query()->find($s->Id);
            $eraFerma = $stato?->ferma;

            if ($ferma && $eraFerma !== true && ! ($primoControllo || $stato === null && $ultimo === null)) {
                $nuoveFerme[] = ['nome' => $s->nomeLeggibile(), 'id' => $s->Id, 'ultimo' => $ultimo];
            }
            if (! $ferma && $eraFerma === true) {
                $ripartite[] = ['nome' => $s->nomeLeggibile(), 'id' => $s->Id, 'ultimo' => $ultimo,
                    'ferma_dal' => $stato->ferma_dal === null ? null : CarbonImmutable::instance($stato->ferma_dal)];
            }

            StatoStazione::query()->updateOrCreate(['id_stazione' => $s->Id], [
                'ultimo_dato' => $ultimo,
                'ferma' => $ferma,
                'ferma_dal' => $ferma ? ($eraFerma === true ? $stato->ferma_dal : ($ultimo ?? $adesso)) : null,
                'controllata_alle' => $adesso,
            ]);
        }

        return ['nuoveFerme' => $nuoveFerme, 'ripartite' => $ripartite, 'primoControllo' => $primoControllo];
    }
}
