<?php

namespace App\Filament\Support;

/**
 * Titoli in italiano con la sola iniziale maiuscola ("Numeri per gli allarmi", non "Numeri Per Gli Allarmi"):
 * Filament di serie mette in maiuscolo ogni parola, come si usa in inglese.
 */
trait EtichetteItaliane
{
    public static function getTitleCaseModelLabel(): string
    {
        return ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return ucfirst(static::getPluralModelLabel());
    }
}
