<?php

namespace App\Console\Commands;

use App\Dati\Periodo;
use App\Dati\Riepilogo;
use App\Dati\SorgenteDati;
use App\Dati\TipoSorgente;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Confronta, per le stazioni classiche, i valori calcolati al momento da DatiStazioniDrop con quelli delle
 * tabelle ricalcolate dai vecchi cron. Serve a verificare il calcolo diretto (M5) sui dati veri.
 * Le tabelle del cron sono aggiornate ogni 19 minuti (giorno) o poche volte al giorno (mese e anno):
 * differenze sugli ultimi dati arrivati dopo l'ultimo ricalcolo sono normali.
 */
class ConfrontaRiepiloghi extends Command
{
    protected $signature = 'dropedia:confronta-riepiloghi {--tutte : mostra anche le stazioni senza differenze}';

    protected $description = 'Confronta i riepiloghi calcolati da DatiStazioniDrop con le tabelle dei vecchi cron';

    private const CAMPI = ['temperaturaMax', 'temperaturaMin', 'umiditaMax', 'umiditaMin', 'pressioneMax', 'pressioneMin',
        'puntoRugiadaMax', 'puntoRugiadaMin', 'windChillMin', 'rafficaMax', 'intensitaPioggiaMax', 'heatIndexMax', 'pioggiaTotale'];

    public function handle(): int
    {
        $db = DB::connection('dropediarete');
        $diretto = new SorgenteDati($db, calcoloDiretto: true);
        $tabelle = new SorgenteDati($db, calcoloDiretto: false);
        $stazioni = $db->table('StazioniDropedia')->orderBy('Nome')->get(['Id', 'Nome', 'IdTipoLink']);
        $conDifferenze = 0;
        $confrontate = 0;

        foreach ($stazioni as $s) {
            if (TipoSorgente::daIdTipoLink((int) $s->IdTipoLink) !== TipoSorgente::Classica) {
                continue;
            }
            $confrontate++;
            $righe = [];

            $a = $diretto->ultimaOsservazione((int) $s->Id, (int) $s->IdTipoLink);
            $b = $tabelle->ultimaOsservazione((int) $s->Id, (int) $s->IdTipoLink);
            if ($a?->dataOra?->format('Y-m-d H:i') !== $b?->dataOra?->format('Y-m-d H:i') || $a?->temperatura !== $b?->temperatura) {
                $righe[] = sprintf('  ultimo dato: diretto %s %s °C | tabelle %s %s °C',
                    $a?->dataOra?->format('d/m/Y H:i') ?? '-', $a->temperatura ?? '-', $b?->dataOra?->format('d/m/Y H:i') ?? '-', $b->temperatura ?? '-');
            }

            $confronti = [
                'giorno' => [$diretto->riepilogoGiorno((int) $s->Id, (int) $s->IdTipoLink), $tabelle->riepilogoGiorno((int) $s->Id, (int) $s->IdTipoLink)],
                'mese' => [$diretto->riepilogoPeriodo((int) $s->Id, (int) $s->IdTipoLink, Periodo::Mese), $tabelle->riepilogoPeriodo((int) $s->Id, (int) $s->IdTipoLink, Periodo::Mese)],
                'anno' => [$diretto->riepilogoPeriodo((int) $s->Id, (int) $s->IdTipoLink, Periodo::Anno), $tabelle->riepilogoPeriodo((int) $s->Id, (int) $s->IdTipoLink, Periodo::Anno)],
            ];
            foreach ($confronti as $nome => [$x, $y]) {
                foreach ($this->differenze($x, $y, $nome === 'giorno') as $d) {
                    $righe[] = "  {$nome}: {$d}";
                }
            }

            if ($righe !== []) {
                $conDifferenze++;
            }
            if ($righe !== [] || $this->option('tutte')) {
                $this->line("{$s->Nome} (n. {$s->Id}, tipo {$s->IdTipoLink})".($righe === [] ? ': uguali' : ''));
                foreach ($righe as $r) {
                    $this->line($r);
                }
            }
        }

        $this->newLine();
        $this->info("Stazioni classiche confrontate: {$confrontate}; con differenze: {$conDifferenze}.");

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function differenze(?Riepilogo $diretto, ?Riepilogo $tabelle, bool $senzaPioggia): array
    {
        if ($diretto === null && $tabelle === null) {
            return [];
        }
        if ($diretto === null || $tabelle === null) {
            return [$diretto === null ? 'nessun dato nel calcolo diretto, presente nelle tabelle' : 'presente nel calcolo diretto, assente nelle tabelle'];
        }

        $diverse = [];
        foreach (self::CAMPI as $campo) {
            if ($senzaPioggia && $campo === 'pioggiaTotale') {
                continue;
            }
            $x = $diretto->{$campo};
            $y = $tabelle->{$campo};
            if (($x === null) !== ($y === null) || ($x !== null && abs($x - $y) > 0.051)) {
                $diverse[] = "{$campo} diretto ".($x ?? '-').' / tabelle '.($y ?? '-');
            }
        }

        return $diverse;
    }
}
