<?php

namespace App\Policies;

use App\Models\Pagina;
use App\Models\User;

/** Pagine di contenuto: le vedono tutti, le modificano redattori e amministratori, le cancellano solo gli amministratori. */
class PaginaPolicy
{
    public function viewAny(User $utente): bool
    {
        return $utente->attivo;
    }

    public function view(User $utente, Pagina $pagina): bool
    {
        return $utente->attivo;
    }

    public function create(User $utente): bool
    {
        return $utente->attivo && $utente->ruolo->modificaPagine();
    }

    public function update(User $utente, Pagina $pagina): bool
    {
        return $this->create($utente);
    }

    /** La home non si cancella. */
    public function delete(User $utente, Pagina $pagina): bool
    {
        return $utente->attivo && $utente->ruolo->gestisceUtenti() && $pagina->slug !== 'home';
    }

    public function deleteAny(User $utente): bool
    {
        return false;
    }
}
