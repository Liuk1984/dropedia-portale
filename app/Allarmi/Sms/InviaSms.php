<?php

namespace App\Allarmi\Sms;

/** Invio di un SMS. Restituisce una riga di esito da salvare nel registro. */
interface InviaSms
{
    public function invia(string $numero, string $testo): string;
}
