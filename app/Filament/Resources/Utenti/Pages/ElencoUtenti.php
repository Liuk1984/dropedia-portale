<?php

namespace App\Filament\Resources\Utenti\Pages;

use App\Filament\Resources\Utenti\UtenteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ElencoUtenti extends ListRecords
{
    protected static string $resource = UtenteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
