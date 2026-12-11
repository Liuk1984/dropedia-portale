<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Scorciatoia per la regola di Seregno: uguale a dropedia:importa-allarme <file> --nome="Vento Seregno". */
class ImportaAllarmeSeregno extends Command
{
    protected $signature = 'dropedia:importa-allarme-seregno {file : percorso del vecchio SendAlarmSmsSeregno.php}';

    protected $description = 'Crea la regola di allarme del vento di Seregno dal vecchio script';

    public function handle(): int
    {
        return $this->call('dropedia:importa-allarme', ['file' => $this->argument('file'), '--nome' => 'Vento Seregno']);
    }
}
