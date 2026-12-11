<?php

namespace App\Allarmi\Sms;

use Illuminate\Support\Facades\Log;

/** Nessun invio: l'SMS va solo nel log. Usato in prova e quando le credenziali SMS non sono configurate. */
class SmsSimulato implements InviaSms
{
    /** @var list<array{numero: string, testo: string}> */
    public array $inviati = [];

    public function invia(string $numero, string $testo): string
    {
        $this->inviati[] = ['numero' => $numero, 'testo' => $testo];
        Log::info('SMS simulato', ['numero' => $numero, 'testo' => $testo]);

        return 'simulato';
    }
}
