<?php

namespace App\Filament\Resources\Pagine\Pages;

use App\Filament\Resources\Pagine\PaginaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ElencoPagine extends ListRecords
{
    protected static string $resource = PaginaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
