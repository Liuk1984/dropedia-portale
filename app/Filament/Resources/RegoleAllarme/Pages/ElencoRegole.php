<?php

namespace App\Filament\Resources\RegoleAllarme\Pages;

use App\Filament\Resources\RegoleAllarme\RegolaAllarmeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ElencoRegole extends ListRecords
{
    protected static string $resource = RegolaAllarmeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
