<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Prepara il DB di test per la connessione `dropediarete` con le tabelle del vecchio schema.
 *
 * Le tabelle sono MyISAM (come in produzione) e non supportano le transazioni:
 * prima di ogni test si svuotano. Il nome del DB deve finire con `_test`, per non toccare mai un DB vero.
 */
trait DropediareteDiTest
{
    private static bool $schemaCreato = false;

    protected function preparaDropediarete(): void
    {
        $conn = DB::connection('dropediarete');
        $nome = (string) $conn->getDatabaseName();
        if (! str_ends_with($nome, '_test')) {
            throw new RuntimeException("I test usano solo un DB che finisce con _test (configurato: {$nome}).");
        }

        if (! self::$schemaCreato) {
            $conn->unprepared((string) file_get_contents(__DIR__.'/dropediarete-test.sql'));
            self::$schemaCreato = true;
        }

        foreach (['StazioniDropedia', 'DropediaLastRedData', 'riepilogogiornalierodropedia',
            'dati_stazioni_wlink1', 'dati_stazioni_wlink2', 'dati_stazioni_qaria', 'comuni',
            'dropediacurrentmonthriepilogue', 'dropediacurrentyearriepilogue', 'DatiStazioniDrop',
            'webcams', 'gruppi_webcam', 'numeri_telefono'] as $tabella) {
            $conn->table($tabella)->truncate();
        }
    }
}
