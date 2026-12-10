<?php

namespace App\Filament\Resources\GruppiWebcam\Pages;

use App\Filament\Resources\GruppiWebcam\GruppoWebcamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class GestisciGruppi extends ManageRecords
{
    protected static string $resource = GruppoWebcamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
