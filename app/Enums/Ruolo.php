<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Ruoli degli utenti del pannello. Ogni utente ha un solo ruolo; i permessi sono qui sotto e le
 * policy (app/Policies) li usano. Nessun ruolo può cancellare una stazione: la si segna come dismessa.
 */
enum Ruolo: string implements HasLabel
{
    /** Tutto, compresi gli utenti. */
    case Amministratore = 'amministratore';

    /** Anagrafica delle stazioni, webcam, numeri di telefono degli allarmi. */
    case Tecnico = 'tecnico';

    /** Pagine di contenuto del sito. */
    case Redattore = 'redattore';

    /** Vede tutto, non modifica niente. */
    case Consultazione = 'consultazione';

    public function getLabel(): string
    {
        return match ($this) {
            self::Amministratore => 'Amministratore',
            self::Tecnico => 'Tecnico',
            self::Redattore => 'Redattore',
            self::Consultazione => 'Sola consultazione',
        };
    }

    public function descrizione(): string
    {
        return match ($this) {
            self::Amministratore => 'Tutto, compresa la gestione degli utenti.',
            self::Tecnico => 'Anagrafica delle stazioni, webcam e numeri degli allarmi.',
            self::Redattore => 'Pagine di contenuto del sito.',
            self::Consultazione => 'Vede i dati del pannello senza modificarli.',
        };
    }

    public function gestisceUtenti(): bool
    {
        return $this === self::Amministratore;
    }

    public function modificaStazioni(): bool
    {
        return in_array($this, [self::Amministratore, self::Tecnico], true);
    }

    public function modificaPagine(): bool
    {
        return in_array($this, [self::Amministratore, self::Redattore], true);
    }
}
