<?php

namespace App\Console\Commands;

use App\Allarmi\Grandezza;
use App\Models\RegolaAllarme;
use Illuminate\Console\Command;

/**
 * Crea una regola di allarme sul vento da un vecchio script (SendAlarmSmsSeregno.php, AllerteMonzaParco.php…):
 * stazione, soglia della raffica e destinatari email sono letti dal file, così gli indirizzi dei clienti non
 * finiscono nel codice del nuovo portale. I numeri SMS restano quelli di numeri_telefono (gestiti nel pannello).
 * Gli indirizzi nelle righe commentate con // non si importano.
 */
class ImportaAllarme extends Command
{
    protected $signature = 'dropedia:importa-allarme {file : percorso del vecchio script} {--nome= : nome della regola}
        {--disattivata : crea la regola spenta (per esempio in attesa della decisione del cliente)}';

    protected $description = 'Crea una regola di allarme sul vento leggendo stazione, soglia e destinatari da un vecchio script';

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        $nome = trim((string) $this->option('nome'));
        if (! is_file($file)) {
            $this->error("File non trovato: {$file}");

            return self::FAILURE;
        }
        if ($nome === '') {
            $this->error('Indica il nome della regola con --nome, per esempio --nome="Vento Seregno".');

            return self::FAILURE;
        }

        $dati = self::leggi((string) file_get_contents($file));
        if ($dati['stazione'] === null || $dati['soglia'] === null) {
            $this->error('Nel file non ho trovato stazione o soglia della raffica: è davvero un vecchio script di allarme?');

            return self::FAILURE;
        }
        if (RegolaAllarme::query()->where('nome', $nome)->exists()) {
            $this->warn("La regola \"{$nome}\" esiste già: non la ricreo.");

            return self::SUCCESS;
        }

        RegolaAllarme::query()->create([
            'nome' => $nome,
            'id_stazione' => $dati['stazione'],
            'grandezza' => Grandezza::Raffica,
            'confronto' => '>',
            'soglia' => $dati['soglia'],
            'messaggio' => 'ALLERTA VENTO STAZIONE {stazione}: VENTO MODERATO, raffica {valore} km/h',
            'sms' => true,
            'email' => true,
            'destinatari_email' => implode("\n", $dati['email']),
            'conferma_entro_minuti' => 60,
            'pausa_ore' => 12,
            'misura_valida_minuti' => 60,
            'attiva' => ! $this->option('disattivata'),
        ]);

        $this->info("Regola \"{$nome}\" creata".($this->option('disattivata') ? ' DISATTIVATA' : '')
            .": stazione {$dati['stazione']}, raffica oltre {$dati['soglia']} km/h, ".count($dati['email']).' destinatari email.');

        return self::SUCCESS;
    }

    /** @return array{stazione: int|null, soglia: float|null, email: list<string>} */
    public static function leggi(string $codice): array
    {
        // Senza le righe commentate con //
        $codice = (string) preg_replace('~^\s*//.*$~m', '', $codice);

        $stazione = preg_match('/WHERE\s+Id\s*=\s*(\d+)/i', $codice, $m) ? (int) $m[1]
            : (preg_match('/\$i\s*=\s*(\d+)\s*;/', $codice, $m) ? (int) $m[1] : null);
        $soglia = preg_match('/if\s*\(\s*\$raffica\s*>\s*([\d.]+)\s*\)/', $codice, $m) ? (float) $m[1] : null;
        preg_match_all('/addAddress\(\s*["\']([^"\']+)["\']\s*\)/', $codice, $m);
        $email = array_values(array_unique(array_filter($m[1], fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)));

        return ['stazione' => $stazione, 'soglia' => $soglia, 'email' => $email];
    }
}
