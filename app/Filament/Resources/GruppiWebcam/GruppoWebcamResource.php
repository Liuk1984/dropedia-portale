<?php

namespace App\Filament\Resources\GruppiWebcam;

use App\Filament\Resources\GruppiWebcam\Pages\GestisciGruppi;
use App\Filament\Support\EtichetteItaliane;
use App\Filament\Support\SceltaStazione;
use App\Models\Anagrafica\GruppoWebcam;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Gruppi di webcam (tabella gruppi_webcam): un gruppo con webcam non si può cancellare. */
class GruppoWebcamResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = GruppoWebcam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Rete';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'gruppo di webcam';

    protected static ?string $pluralModelLabel = 'gruppi di webcam';

    protected static ?string $slug = 'gruppi-webcam';

    protected static ?string $recordTitleAttribute = 'nome_menu';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nome_menu')->label('Titolo mostrato nella pagina')->required()->maxLength(150),
            TextInput::make('nome_gruppo')->label('Nome interno')->required()->maxLength(150)
                ->helperText('Senza spazi, per esempio webcam_motta.')->alphaDash(),
            SceltaStazione::make('id_stazione', ancheNessuna: true),
            Toggle::make('is_principale')->label('Gruppo principale della stazione'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nome_menu')
            ->modifyQueryUsing(fn ($query) => $query->with('stazione')->withCount('webcams'))
            ->columns([
                TextColumn::make('nome_menu')->label('Titolo')->searchable()->sortable(),
                TextColumn::make('nome_gruppo')->label('Nome interno'),
                TextColumn::make('id_stazione')->label('Stazione')
                    ->formatStateUsing(fn (GruppoWebcam $record): string => SceltaStazione::nome($record->stazione, $record->id_stazione)),
                TextColumn::make('webcams_count')->label('Webcam'),
                IconColumn::make('is_principale')->label('Principale')->boolean()->falseColor('gray'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (GruppoWebcam $record): bool => $record->webcams()->exists())
                    ->modalDescription('Il gruppo non ha webcam e verrà cancellato.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => GestisciGruppi::route('/'),
        ];
    }
}
