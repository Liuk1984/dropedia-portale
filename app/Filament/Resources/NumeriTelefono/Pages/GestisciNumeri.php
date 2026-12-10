<?php

namespace App\Filament\Resources\NumeriTelefono\Pages;

use App\Filament\Resources\NumeriTelefono\NumeroTelefonoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/** Numeri in un'unica pagina: creazione e modifica in finestre sopra l'elenco. */
class GestisciNumeri extends ManageRecords
{
    protected static string $resource = NumeroTelefonoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
