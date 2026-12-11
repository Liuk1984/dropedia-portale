<?php

namespace App\Filament\Resources\RegoleAllarme\Pages;

use App\Filament\Resources\RegoleAllarme\RegolaAllarmeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class ModificaRegola extends EditRecord
{
    protected static string $resource = RegolaAllarmeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
