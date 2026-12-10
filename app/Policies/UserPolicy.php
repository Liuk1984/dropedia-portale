<?php

namespace App\Policies;

use App\Models\User;

/** Utenti del pannello: solo gli amministratori li gestiscono. Nessuno può cancellare se stesso. */
class UserPolicy
{
    public function viewAny(User $utente): bool
    {
        return $utente->attivo && $utente->ruolo->gestisceUtenti();
    }

    public function view(User $utente, User $altro): bool
    {
        return $this->viewAny($utente);
    }

    public function create(User $utente): bool
    {
        return $this->viewAny($utente);
    }

    public function update(User $utente, User $altro): bool
    {
        return $this->viewAny($utente);
    }

    public function delete(User $utente, User $altro): bool
    {
        return $this->viewAny($utente) && ! $utente->is($altro);
    }

    public function deleteAny(User $utente): bool
    {
        return false;
    }
}
