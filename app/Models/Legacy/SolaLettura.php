<?php

namespace App\Models\Legacy;

use LogicException;

/**
 * Impedisce di scrivere sulle tabelle di dropediarete da un modello Eloquent.
 * Lo schema di dropediarete è condiviso con i parser Java e non deve cambiare: le scritture
 * (amministrazione delle stazioni) passeranno da servizi dedicati e verificati.
 */
trait SolaLettura
{
    public static function bootSolaLettura(): void
    {
        $blocca = static function (): never {
            throw new LogicException('Le tabelle di dropediarete sono in sola lettura da questo modello ('.static::class.').');
        };

        static::saving($blocca);
        static::deleting($blocca);
    }
}
