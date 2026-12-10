<?php

namespace App\Filament\Resources\Stazioni\Pages;

use App\Filament\Resources\Stazioni\StazioneResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ElencoStazioni extends ListRecords
{
    protected static string $resource = StazioneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
