<?php

namespace App\Dati;

use Carbon\CarbonImmutable;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/** Scrive in un file .xlsx temporaneo i dati di Esportazione (libreria OpenSpout, scrittura a flusso). */
class FileExcel
{
    public const MISURE = 'misure';

    public const GIORNI = 'giorni';

    public function __construct(private readonly Esportazione $esportazione) {}

    /** @return string percorso del file temporaneo: chi lo usa lo cancella dopo l'invio */
    public function crea(string $nomeStazione, int $idStazione, int $idTipoLink, CarbonImmutable $da, CarbonImmutable $a, string $tipo): string
    {
        $percorso = tempnam(sys_get_temp_dir(), 'dropedia-').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($percorso);

        $titolo = (new Style)->setFontBold()->setFontSize(14);
        $grassetto = (new Style)->setFontBold();
        $writer->getCurrentSheet()->setName($tipo === self::GIORNI ? 'Riepilogo giornaliero' : 'Misure');

        $writer->addRow(Row::fromValues([
            ($tipo === self::GIORNI ? 'Riepilogo giornaliero' : 'Misure').' della stazione '.$nomeStazione
            .' dal '.$da->format('d/m/Y').' al '.$a->format('d/m/Y'),
        ], $titolo));
        $writer->addRow(Row::fromValues(['Dropedia - www.dropedia.it - esportato il '.CarbonImmutable::now()->format('d/m/Y H:i')]));
        $writer->addRow(Row::fromValues([]));

        if ($tipo === self::GIORNI) {
            $writer->addRow(Row::fromValues($this->esportazione->intestazioneGiorni(), $grassetto));
            $righe = $this->esportazione->giorni($idStazione, $idTipoLink, $da, $a);
        } else {
            $writer->addRow(Row::fromValues($this->esportazione->intestazioneMisure($idTipoLink), $grassetto));
            $righe = $this->esportazione->misure($idStazione, $idTipoLink, $da, $a);
        }

        $quante = 0;
        foreach ($righe as $riga) {
            $writer->addRow(Row::fromValues($riga));
            $quante++;
        }
        if ($quante === 0) {
            $writer->addRow(Row::fromValues(['Nessun dato nel periodo scelto.']));
        }

        $writer->close();

        return $percorso;
    }

    public static function nomeFile(string $nomeStazione, CarbonImmutable $da, CarbonImmutable $a, string $tipo): string
    {
        $nome = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $nomeStazione) ?: 'stazione'), '-');

        return sprintf('Dropedia %s %s %s-%s.xlsx', $nome, $tipo === self::GIORNI ? 'riepilogo' : 'misure', $da->format('Ymd'), $a->format('Ymd'));
    }
}
