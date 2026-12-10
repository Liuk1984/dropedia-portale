<?php

namespace App\Filament\Resources\Utenti;

use App\Filament\Resources\Utenti\Pages\CreaUtente;
use App\Filament\Resources\Utenti\Pages\ElencoUtenti;
use App\Filament\Resources\Utenti\Pages\ModificaUtente;
use App\Filament\Resources\Utenti\Schemas\UtenteForm;
use App\Filament\Resources\Utenti\Tables\UtentiTable;
use App\Filament\Support\EtichetteItaliane;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Utenti del pannello: solo gli amministratori (App\Policies\UserPolicy). */
class UtenteResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Amministrazione';

    protected static ?string $modelLabel = 'utente';

    protected static ?string $pluralModelLabel = 'utenti';

    protected static ?string $slug = 'utenti';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return UtenteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UtentiTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ElencoUtenti::route('/'),
            'create' => CreaUtente::route('/nuovo'),
            'edit' => ModificaUtente::route('/{record}/modifica'),
        ];
    }
}
