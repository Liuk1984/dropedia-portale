<?php

namespace App\Monitoraggio;

/** Legge lo spazio del disco che contiene una cartella. Separato per poterlo sostituire nei test. */
class LettoreDisco
{
    /** @return array{totale: float, libero: float}|null null se la cartella non esiste o non si legge */
    public function spazio(string $cartella): ?array
    {
        if (! is_dir($cartella)) {
            return null;
        }

        $totale = @disk_total_space($cartella);
        $libero = @disk_free_space($cartella);

        if ($totale === false || $libero === false || $totale <= 0) {
            return null;
        }

        return ['totale' => $totale, 'libero' => $libero];
    }
}
