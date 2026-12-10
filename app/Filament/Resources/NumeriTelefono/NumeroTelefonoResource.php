<?php

namespace App\Filament\Resources\NumeriTelefono;

use App\Filament\Resources\NumeriTelefono\Pages\GestisciNumeri;
use App\Filament\Support\EtichetteItaliane;
use App\Filament\Support\SceltaStazione;
use App\Models\Anagrafica\NumeroTelefono;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Numeri che ricevono gli SMS di allarme (tabella numeri_telefono). Permessi in App\Policies\AnagraficaPolicy.
 * Oggi gli SMS partono solo per Seregno; gli script di Monza Parco sono fermi (Documentazione/04).
 */
class NumeroTelefonoResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = NumeroTelefono::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'Rete';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'numero per gli allarmi';

    protected static ?string $pluralModelLabel = 'numeri per gli allarmi';

    protected static ?string $slug = 'numeri-allarmi';

    protected static ?string $recordTitleAttribute = 'persona';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('persona')->label('Persona o ruolo')->required()->maxLength(250)
                ->helperText('Per esempio "Reperibile protezione civile": la SIM può cambiare persona ogni anno.'),
            TextInput::make('numero')->label('Numero')->required()->tel()
                ->rule('regex:/^\+?[0-9][0-9\s\-\.\/]{5,20}$/')
                ->rule(fn () => function (string $attributo, mixed $valore, \Closure $errore): void {
                    if (strlen((string) preg_replace('/[\s\-\.\/]/', '', (string) $valore)) > 15) {
                        $errore('Il numero può avere al massimo 15 cifre.');
                    }
                })
                ->helperText('Con o senza prefisso internazionale; spazi e trattini vengono tolti.'),
            SceltaStazione::make('idStazione')->helperText('Gli SMS partono quando questa stazione supera le soglie di allarme.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('persona')
            ->modifyQueryUsing(fn ($query) => $query->with('stazione'))
            ->columns([
                TextColumn::make('persona')->label('Persona o ruolo')->searchable()->sortable(),
                TextColumn::make('numero')->searchable()->copyable(),
                TextColumn::make('idStazione')->label('Stazione')
                    ->formatStateUsing(fn (NumeroTelefono $record): string => SceltaStazione::nome($record->stazione, $record->idStazione))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('idStazione')->label('Stazione')->options(fn (): array => SceltaStazione::opzioni())->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Il numero non riceverà più gli SMS di allarme.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => GestisciNumeri::route('/'),
        ];
    }
}
