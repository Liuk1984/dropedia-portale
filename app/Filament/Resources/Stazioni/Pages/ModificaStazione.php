<?php

namespace App\Filament\Resources\Stazioni\Pages;

use App\Filament\Resources\Stazioni\StazioneResource;
use Filament\Resources\Pages\EditRecord;

/** Niente pulsante "Elimina": le stazioni si segnano come dismesse (campo nel modulo). */
class ModificaStazione extends EditRecord
{
    protected static string $resource = StazioneResource::class;
}
