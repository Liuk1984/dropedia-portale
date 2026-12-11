<?php

namespace App\Console\Commands;

use App\Mail\AvvisoStazioniFerme;
use App\Monitoraggio\StazioniFerme;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Avvisa il team quando una stazione in servizio smette di trasmettere o riparte (schedulato ogni ora). */
class ControllaStazioniFerme extends Command
{
    protected $signature = 'dropedia:controlla-stazioni-ferme {--senza-email : mostra l\'esito senza mandare l\'avviso}';

    protected $description = 'Avvisa via email quando una stazione smette di trasmettere o riparte';

    public function handle(StazioniFerme $controllo): int
    {
        $ore = (int) config('monitoraggio.ore_stazione_ferma');
        $esito = $controllo->controlla();

        if ($esito['primoControllo']) {
            $this->info('Primo controllo: registro lo stato attuale di tutte le stazioni senza mandare avvisi.');
        }
        foreach ($esito['nuoveFerme'] as $s) {
            $this->line("Ferma: {$s['nome']} (n. {$s['id']}), ultimo dato ".($s['ultimo']?->format('d/m/Y H:i') ?? 'mai'));
        }
        foreach ($esito['ripartite'] as $s) {
            $this->line("Ripartita: {$s['nome']} (n. {$s['id']})");
        }

        if ($esito['nuoveFerme'] === [] && $esito['ripartite'] === []) {
            $this->line('Nessun cambiamento.');

            return self::SUCCESS;
        }

        Log::warning('Stazioni ferme o ripartite', ['ferme' => array_column($esito['nuoveFerme'], 'id'), 'ripartite' => array_column($esito['ripartite'], 'id')]);
        /** @var list<string> $destinatari */
        $destinatari = (array) config('monitoraggio.destinatari');
        if ($destinatari !== [] && ! $this->option('senza-email')) {
            Mail::to($destinatari)->send(new AvvisoStazioniFerme($esito['nuoveFerme'], $esito['ripartite'], $ore));
        }

        return self::SUCCESS;
    }
}
