<?php

namespace App\Support;

/** Formattazione dei valori per le pagine, all'italiana (virgola decimale). */
final class Formato
{
    /** Numero con i decimali indicati e l'unità; un trattino se il dato manca. */
    public static function numero(?float $valore, string $unita = '', int $decimali = 1): string
    {
        if ($valore === null) {
            return '–';
        }

        return number_format($valore, $decimali, ',', '.').$unita;
    }
}
