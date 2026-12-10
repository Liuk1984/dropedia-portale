<?php

namespace App\Console\Commands;

use App\Mail\AvvisoSpazioDisco;
use App\Monitoraggio\ControlloDisco;
use App\Monitoraggio\LettoreDisco;
use App\Monitoraggio\StatoDisco;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ControllaDisco extends Command
{
    protected $signature = 'dropedia:controlla-disco {--senza-email : mostra l\'esito senza mandare l\'avviso}';

    protected $description = 'Controlla lo spazio su disco e avvisa via email se supera le soglie';

    public function handle(LettoreDisco $lettore): int
    {
        $controllo = new ControlloDisco(
            $lettore,
            (int) config('monitoraggio.soglia_avviso'),
            (int) config('monitoraggio.soglia_critica'),
        );

        /** @var list<string> $cartelle */
        $cartelle = (array) config('monitoraggio.cartelle');
        $esiti = $controllo->controlla($cartelle);

        foreach ($esiti as $esito) {
            $this->line($esito->descrizione());
        }

        $problemi = array_values(array_filter($esiti, fn (StatoDisco $e) => $e->daSegnalare()));

        if ($problemi === []) {
            return self::SUCCESS;
        }

        Log::warning('Spazio su disco oltre soglia', ['esiti' => array_map(fn (StatoDisco $e) => $e->descrizione(), $problemi)]);

        /** @var list<string> $destinatari */
        $destinatari = (array) config('monitoraggio.destinatari');

        if ($destinatari !== [] && ! $this->option('senza-email')) {
            Mail::to($destinatari)->send(new AvvisoSpazioDisco($problemi));
        }

        return self::FAILURE;
    }
}
