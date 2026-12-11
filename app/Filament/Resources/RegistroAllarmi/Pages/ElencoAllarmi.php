<?php

namespace App\Filament\Resources\RegistroAllarmi\Pages;

use App\Filament\Resources\RegistroAllarmi\AllarmeInviatoResource;
use Filament\Resources\Pages\ListRecords;

class ElencoAllarmi extends ListRecords
{
    protected static string $resource = AllarmeInviatoResource::class;
}
