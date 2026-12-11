<?php

namespace App\Console\Commands;

use App\Allarmi\Controllo;
use Illuminate\Console\Command;

/** Controlla le regole di allarme (schedulato ogni 3 minuti). In prova finché DROPEDIA_ALLARMI_INVIO_REALE=false. */
class ControllaAllarmi extends Command
{
    protected $signature = 'dropedia:controlla-allarmi';

    protected $description = 'Controlla le regole di allarme sulle ultime misure e manda gli avvisi';

    public function handle(Controllo $controllo): int
    {
        if (! config('allarmi.invio_reale')) {
            $this->warn('Modalità prova: nessun SMS né email viene mandato davvero.');
        }
        foreach ($controllo->esegui() as $riga) {
            $this->line($riga);
        }

        return self::SUCCESS;
    }
}
