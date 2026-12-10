<?php

namespace App\Policies;

use App\Models\Anagrafica\Stazione;
use App\Models\User;

/** Anagrafica delle stazioni: la vedono tutti gli utenti del pannello, la modificano tecnici e amministratori. */
class StazionePolicy
{
    public function viewAny(User $utente): bool
    {
        return $utente->attivo;
    }

    public function view(User $utente, Stazione $stazione): bool
    {
        return $utente->attivo;
    }

    public function create(User $utente): bool
    {
        return $utente->attivo && $utente->ruolo->modificaStazioni();
    }

    public function update(User $utente, Stazione $stazione): bool
    {
        return $utente->attivo && $utente->ruolo->modificaStazioni();
    }

    /** Le stazioni non si cancellano: hanno anni di dati collegati. Si segnano come dismesse. */
    public function delete(User $utente, Stazione $stazione): bool
    {
        return false;
    }

    public function deleteAny(User $utente): bool
    {
        return false;
    }
}
