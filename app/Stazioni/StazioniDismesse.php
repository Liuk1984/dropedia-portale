<?php

namespace App\Stazioni;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * Id delle stazioni segnate come dismesse nell'anagrafica (colonna StazioniDropedia.Dismessa).
 * Escono dalla tabella della home e dal menu; le loro pagine restano raggiungibili.
 *
 * Se la colonna non c'è ancora (script database/legacy/modifiche/2026-12-10-stazioni-dismessa.sql non
 * eseguito) il sito non si rompe: nessuna stazione risulta dismessa e l'errore va nel log.
 */
class StazioniDismesse
{
    /** @var list<int>|null */
    private ?array $ids = null;

    public function __construct(private readonly ConnectionInterface $db) {}

    /** @return list<int> */
    public function ids(): array
    {
        if ($this->ids !== null) {
            return $this->ids;
        }

        try {
            $this->ids = $this->db->table('StazioniDropedia')->where('Dismessa', 1)->pluck('Id')
                ->map(fn ($id) => (int) $id)->values()->all();
        } catch (QueryException $e) {
            Log::warning('Impossibile leggere le stazioni dismesse: manca la colonna Dismessa?', ['errore' => $e->getMessage()]);
            $this->ids = [];
        }

        return $this->ids;
    }

    public function contiene(int $id): bool
    {
        return in_array($id, $this->ids(), true);
    }
}
