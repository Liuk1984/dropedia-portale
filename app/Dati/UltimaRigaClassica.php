<?php

namespace App\Dati;

use Illuminate\Database\ConnectionInterface;

/**
 * Ultima riga di una stazione classica (DatiStazioniDrop o DropediaLastRedData), cercata in due passi.
 *
 * Le tabelle hanno data e ora in due colonne e l'indice `data_staz` copre solo (IdStazione, data):
 * un unico ORDER BY data DESC, ora DESC costringe MySQL a ordinare tutta la storia della stazione
 * (centinaia di migliaia di righe in produzione, decine di secondi per la home). Qui prima si prende
 * il giorno più recente, che MySQL legge dall'indice, poi l'ora più recente solo in quel giorno.
 */
final class UltimaRigaClassica
{
    /** @param list<string> $colonne */
    public static function trova(ConnectionInterface $db, string $tabella, int $idStazione, array $colonne = ['*']): ?object
    {
        $giorno = $db->table($tabella)->where('IdStazione', $idStazione)->max('data');

        if ($giorno === null) {
            // Nessuna riga, o solo righe senza data: come prima, la prima che capita (sono poche)
            return $db->table($tabella)->where('IdStazione', $idStazione)->orderByDesc('ora')->first($colonne);
        }

        return $db->table($tabella)
            ->where('IdStazione', $idStazione)
            ->where('data', $giorno)
            ->orderByDesc('ora')
            ->first($colonne);
    }
}
