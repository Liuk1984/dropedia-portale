<?php

namespace App\Filament\Resources\Pagine\Pages;

use App\Filament\Resources\Pagine\PaginaResource;
use App\Models\Pagina;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class ModificaPagina extends EditRecord
{
    protected static string $resource = PaginaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('apri')->label('Apri nel sito')->color('gray')
                ->url(fn (Pagina $record): string => $record->url(), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [...$data, 'modificata_da' => auth()->id()];
    }
}
