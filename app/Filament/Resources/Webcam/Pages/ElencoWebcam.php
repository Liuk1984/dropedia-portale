<?php

namespace App\Filament\Resources\Webcam\Pages;

use App\Filament\Resources\Webcam\WebcamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ElencoWebcam extends ListRecords
{
    protected static string $resource = WebcamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
