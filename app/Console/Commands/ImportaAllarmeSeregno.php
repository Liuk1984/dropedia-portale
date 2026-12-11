<?php

namespace App\Console\Commands;

use App\Allarmi\Grandezza;
use App\Models\RegolaAllarme;
use Illuminate\Console\Command;

/**
 * Crea la regola "Vento Seregno" dal vecchio SendAlarmSmsSeregno.php: stazione, soglia e destinatari email
 * letti dal file, così gli indirizzi dei clienti non finiscono nel codice del nuovo portale.
 * I numeri SMS restano quelli di numeri_telefono (gestiti nel pannello).
 */
class ImportaAllarmeSeregno extends Command
{
    protected $signature = 'dropedia:importa-allarme-seregno {file : percorso del vecchio SendAlarmSmsSeregno.php}';

    protected $description = 'Crea la regola di allarme del vento di Seregno dal vecchio script';

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error("File non trovato: {$file}");

            return self::FAILURE;
        }
        $codice = (string) file_get_contents($file);

        $stazione = preg_match('/\$i\s*=\s*(\d+)\s*;/', $codice, $m) ? (int) $m[1] : null;
        $soglia = preg_match('/if\s*\(\s*\$raffica\s*>\s*([\d.]+)\s*\)/', $codice, $m) ? (float) $m[1] : null;
        preg_match_all('/addAddress\(\s*["\']([^"\']+)["\']\s*\)/', $codice, $m);
        $email = array_values(array_unique(array_filter($m[1], fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)));

        if ($stazione === null || $soglia === null) {
            $this->error('Nel file non ho trovato stazione o soglia: è davvero SendAlarmSmsSeregno.php?');

            return self::FAILURE;
        }
        if (RegolaAllarme::query()->where('nome', 'Vento Seregno')->exists()) {
            $this->warn('La regola "Vento Seregno" esiste già: non la ricreo.');

            return self::SUCCESS;
        }

        RegolaAllarme::query()->create([
            'nome' => 'Vento Seregno',
            'id_stazione' => $stazione,
            'grandezza' => Grandezza::Raffica,
            'confronto' => '>',
            'soglia' => $soglia,
            'messaggio' => 'ALLERTA VENTO STAZIONE {stazione}: VENTO MODERATO, raffica {valore} km/h',
            'sms' => true,
            'email' => true,
            'destinatari_email' => implode("\n", $email),
            'conferma_entro_minuti' => 60,
            'pausa_ore' => 12,
            'misura_valida_minuti' => 60,
            'attiva' => true,
        ]);

        $this->info("Regola \"Vento Seregno\" creata: stazione {$stazione}, raffica oltre {$soglia} km/h, ".count($email).' destinatari email.');

        return self::SUCCESS;
    }
}
