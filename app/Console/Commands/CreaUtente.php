<?php

namespace App\Console\Commands;

use App\Enums\Ruolo;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/** Crea un utente del pannello da riga di comando: serve soprattutto per il primo amministratore. */
class CreaUtente extends Command
{
    protected $signature = 'dropedia:crea-utente {email? : email dell\'utente} {--nome=} {--ruolo=}';

    protected $description = 'Crea un utente del pannello di amministrazione (/admin)';

    public function handle(): int
    {
        $email = $this->argument('email') ?: text('Email', required: true);
        $nome = $this->option('nome') ?: text('Nome e cognome', required: true);
        $ruolo = Ruolo::tryFrom((string) $this->option('ruolo')) ?? Ruolo::from((string) select(
            'Ruolo',
            collect(Ruolo::cases())->mapWithKeys(fn (Ruolo $r) => [$r->value => $r->getLabel().' - '.$r->descrizione()])->all(),
            default: Ruolo::Amministratore->value,
        ));
        $password = password('Password (almeno 12 caratteri, lettere e numeri)', required: true);

        $controllo = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', Password::min(12)->letters()->numbers()]],
        );
        if ($controllo->fails()) {
            foreach ($controllo->errors()->all() as $errore) {
                $this->error($errore);
            }

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $nome,
            'email' => $email,
            'password' => $password,
            'ruolo' => $ruolo,
            'attivo' => true,
        ]);

        $this->info("Utente {$email} creato con ruolo {$ruolo->getLabel()}. Al primo accesso a /admin configurerà la verifica in due passaggi.");

        return self::SUCCESS;
    }
}
