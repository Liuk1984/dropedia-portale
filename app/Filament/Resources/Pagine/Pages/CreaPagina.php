<?php

namespace App\Filament\Resources\Pagine\Pages;

use App\Filament\Resources\Pagine\PaginaResource;
use Filament\Resources\Pages\CreateRecord;

class CreaPagina extends CreateRecord
{
    protected static string $resource = PaginaResource::class;

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'modificata_da' => auth()->id()];
    }
}
