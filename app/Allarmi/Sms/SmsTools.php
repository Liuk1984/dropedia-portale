<?php

namespace App\Allarmi\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * SMS con l'API REST di smstools.it, come DatabaseManager::SendSmsfunctionGet del vecchio portale
 * (POST from/to/text con autenticazione di base). Chiave e segreto NUOVI in DROPEDIA_SMS_CHIAVE e
 * DROPEDIA_SMS_SEGRETO: quelli scritti nel vecchio codice sono da considerare rubati.
 */
class SmsTools implements InviaSms
{
    public function __construct(
        private readonly string $chiave,
        private readonly string $segreto,
        private readonly string $mittente = 'dropedia',
        private readonly string $indirizzo = 'https://api.smstools.it/rest/api/sms/send',
    ) {}

    public function invia(string $numero, string $testo): string
    {
        try {
            $risposta = Http::asForm()
                ->withBasicAuth($this->chiave, $this->segreto)
                ->timeout(20)
                ->post($this->indirizzo, ['from' => $this->mittente, 'to' => $numero, 'text' => $testo]);

            return ($risposta->successful() ? 'inviato' : 'errore '.$risposta->status()).' '.mb_substr($risposta->body(), 0, 200);
        } catch (Throwable $e) {
            return 'errore: '.mb_substr($e->getMessage(), 0, 200);
        }
    }
}
