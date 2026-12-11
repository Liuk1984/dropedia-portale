<?php

namespace App\Filament\Resources\VociMenu\Pages;

use App\Filament\Resources\VociMenu\VoceMenuResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class GestisciVociMenu extends ManageRecords
{
    protected static string $resource = VoceMenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
