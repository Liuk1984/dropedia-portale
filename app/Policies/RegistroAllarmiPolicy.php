<?php

namespace App\Policies;

use App\Models\AllarmeInviato;
use App\Models\User;

/** Registro degli allarmi: lo vedono tutti gli utenti del pannello; lo scrive solo il controllo automatico. */
class RegistroAllarmiPolicy
{
    public function viewAny(User $utente): bool
    {
        return $utente->attivo;
    }

    public function view(User $utente, AllarmeInviato $allarme): bool
    {
        return $utente->attivo;
    }

    public function create(User $utente): bool
    {
        return false;
    }

    public function update(User $utente, AllarmeInviato $allarme): bool
    {
        return false;
    }

    public function delete(User $utente, AllarmeInviato $allarme): bool
    {
        return false;
    }

    public function deleteAny(User $utente): bool
    {
        return false;
    }
}
