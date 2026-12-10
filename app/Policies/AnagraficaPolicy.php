<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Numeri degli allarmi, webcam e gruppi di webcam: li vedono tutti gli utenti del pannello,
 * li modificano e cancellano tecnici e amministratori.
 */
class AnagraficaPolicy
{
    public function viewAny(User $utente): bool
    {
        return $utente->attivo;
    }

    public function view(User $utente, Model $record): bool
    {
        return $utente->attivo;
    }

    public function create(User $utente): bool
    {
        return $utente->attivo && $utente->ruolo->modificaStazioni();
    }

    public function update(User $utente, Model $record): bool
    {
        return $this->create($utente);
    }

    public function delete(User $utente, Model $record): bool
    {
        return $this->create($utente);
    }

    public function deleteAny(User $utente): bool
    {
        return $this->create($utente);
    }
}
