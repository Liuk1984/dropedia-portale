<?php

namespace App\Filament\Resources\Stazioni;

use App\Filament\Resources\Stazioni\Pages\CreaStazione;
use App\Filament\Resources\Stazioni\Pages\ElencoStazioni;
use App\Filament\Resources\Stazioni\Pages\ModificaStazione;
use App\Filament\Resources\Stazioni\Schemas\StazioneForm;
use App\Filament\Resources\Stazioni\Tables\StazioniTable;
use App\Filament\Support\EtichetteItaliane;
use App\Models\Anagrafica\Stazione;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Anagrafica delle stazioni (StazioniDropedia). Permessi in App\Policies\StazionePolicy. */
class StazioneResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = Stazione::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = 'Rete';

    protected static ?string $modelLabel = 'stazione';

    protected static ?string $pluralModelLabel = 'stazioni';

    protected static ?string $slug = 'stazioni';

    protected static ?string $recordTitleAttribute = 'Nome';

    public static function form(Schema $schema): Schema
    {
        return StazioneForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StazioniTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ElencoStazioni::route('/'),
            'create' => CreaStazione::route('/nuova'),
            'edit' => ModificaStazione::route('/{record}/modifica'),
        ];
    }
}
