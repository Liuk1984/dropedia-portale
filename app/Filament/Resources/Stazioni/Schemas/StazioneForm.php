<?php

namespace App\Filament\Resources\Stazioni\Schemas;

use App\Models\Anagrafica\Stazione;
use App\Models\Legacy\Comune;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StazioneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Dati della stazione')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextInput::make('Nome')->required()->maxLength(50)->columnSpan(2),
                        Select::make('IdCitta')
                            ->label('Comune')
                            ->required()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Comune::query()
                                ->where('nome', 'like', '%'.$search.'%')->orderBy('nome')->limit(50)->pluck('nome', 'id')->all())
                            ->getOptionLabelUsing(fn ($value): ?string => Comune::query()->find($value)?->nome),
                        Select::make('IdTipoLink')
                            ->label('Tipo di collegamento')
                            ->required()
                            ->options(Stazione::TIPI_COLLEGAMENTO)
                            ->helperText('Decide da quali tabelle il portale legge i dati.'),
                        TextInput::make('Lat')->label('Latitudine')->required()->numeric()->minValue(-90)->maxValue(90),
                        TextInput::make('Lng')->label('Longitudine')->required()->numeric()->minValue(-180)->maxValue(180),
                        TextInput::make('Alt')->label('Altitudine (m)')->required()->integer(),
                        TextInput::make('Link')->label('Origine dei dati')->maxLength(250)->columnSpan(2)
                            ->helperText('Indirizzo o file da cui i parser leggono i dati, come nel vecchio sistema.'),
                    ]),
                Section::make('Pagina pubblica')
                    ->columns(2)
                    ->schema([
                        Toggle::make('HasPage')->label('Ha una pagina pubblica')->helperText('Compare nella tabella della home.'),
                        TextInput::make('VoceMenu')->label('Nome nel menu')->maxLength(150),
                        TextInput::make('UrlEnte')->label('Sito dell\'ente')->url()->maxLength(200),
                        TextInput::make('link_nominale')->label('Link nominale')->maxLength(250),
                        TextInput::make('Immagine')->label('Logo dell\'ente (percorso)')->maxLength(200),
                        TextInput::make('ImmagineStazione')->label('Foto della stazione (percorso)')->maxLength(200),
                        TextInput::make('MeteoStazione')->label('Previsioni (indirizzo dell\'iframe)')->maxLength(200)->columnSpanFull(),
                    ]),
                Section::make('Sensori e stato')
                    ->columns(1)
                    ->schema([
                        Toggle::make('HasUv')->label('Sensore UV'),
                        Toggle::make('HasRadSol')->label('Sensore di radiazione solare'),
                        Toggle::make('monitored')->label('Controllata dagli allarmi')
                            ->helperText('Gli script di allarme considerano solo le stazioni controllate.'),
                        Toggle::make('Dismessa')->label('Dismessa')
                            ->helperText('Esce dalla home e dal menu; la sua pagina resta raggiungibile.'),
                        Textarea::make('Note')->maxLength(250)->rows(3),
                    ]),
            ]);
    }
}
