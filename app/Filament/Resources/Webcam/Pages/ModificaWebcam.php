<?php

namespace App\Filament\Resources\Webcam\Pages;

use App\Filament\Resources\Webcam\WebcamResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class ModificaWebcam extends EditRecord
{
    protected static string $resource = WebcamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
