<?php

namespace App\Filament\Resources\Webcam;

use App\Filament\Resources\Webcam\Pages\CreaWebcam;
use App\Filament\Resources\Webcam\Pages\ElencoWebcam;
use App\Filament\Resources\Webcam\Pages\ModificaWebcam;
use App\Filament\Support\EtichetteItaliane;
use App\Filament\Support\SceltaStazione;
use App\Models\Anagrafica\GruppoWebcam;
use App\Models\Anagrafica\Webcam;
use App\Stazioni\ImmaginiWebcam;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Webcam (tabella webcams). Le immagini arrivano via FTP in stazioni/; qui si dice solo dove trovarle. */
class WebcamResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = Webcam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string|UnitEnum|null $navigationGroup = 'Rete';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'webcam';

    protected static ?string $pluralModelLabel = 'webcam';

    protected static ?string $slug = 'webcam';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Webcam')->columns(2)->columnSpanFull()->schema([
                TextInput::make('nome')->label('Nome mostrato sotto l\'immagine')->required()->maxLength(250)->columnSpanFull(),
                SceltaStazione::make('id_stazione', ancheNessuna: true),
                Select::make('id_gruppo')
                    ->label('Gruppo')
                    ->required()
                    ->options(fn (): array => GruppoWebcam::query()->orderBy('nome_menu')->pluck('nome_menu', 'id')->all())
                    ->helperText('La pagina webcams.php di una stazione mostra i gruppi collegati a quella stazione.'),
                Toggle::make('is_principale')->label('Webcam principale del gruppo'),
            ]),
            Section::make('Immagine')->columns(1)->columnSpanFull()->schema([
                Select::make('tipo_webcam')->label('Come si trova l\'immagine')->required()->options(Webcam::TIPI)->default(2)->live(),
                TextInput::make('percorso_fisso')
                    ->label('Indirizzo dell\'immagine')
                    ->url()->maxLength(250)
                    ->required(fn (Get $get): bool => (int) $get('tipo_webcam') === 2)
                    ->visible(fn (Get $get): bool => (int) $get('tipo_webcam') === 2)
                    ->helperText('Per esempio http://www.dropedia.it/stazioni/mottamadesimowebcam/nord.jpg: le immagini sotto /stazioni/ si servono dal portale stesso.'),
                TextInput::make('percorso')
                    ->label('Cartella sotto stazioni/')
                    ->maxLength(250)
                    ->required(fn (Get $get): bool => (int) $get('tipo_webcam') === 1)
                    ->visible(fn (Get $get): bool => (int) $get('tipo_webcam') === 1)
                    ->rule('not_regex:/\.\./')
                    ->helperText('Per esempio mottamadesimowebcam/[DATA]/ : [DATA] diventa la data di oggi nel formato AAAA-MM-GG.'),
                Textarea::make('note')->rows(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->modifyQueryUsing(fn ($query) => $query->with(['stazione', 'gruppo']))
            ->columns([
                ImageColumn::make('anteprima')
                    ->state(fn (Webcam $record): ?string => app(ImmaginiWebcam::class)->attuale($record->comeNelSito())['url'])
                    ->imageHeight(48)
                    ->defaultImageUrl(null),
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('id_stazione')->label('Stazione')
                    ->formatStateUsing(fn (Webcam $record): string => SceltaStazione::nome($record->stazione, $record->id_stazione)),
                TextColumn::make('gruppo.nome_menu')->label('Gruppo'),
                TextColumn::make('tipo_webcam')->label('Immagine')
                    ->formatStateUsing(fn (int $state): string => $state === 2 ? 'Nome fisso' : 'Più recente della cartella'),
                IconColumn::make('is_principale')->label('Principale')->boolean()->falseColor('gray'),
            ])
            ->filters([
                SelectFilter::make('id_stazione')->label('Stazione')->options(fn (): array => SceltaStazione::opzioni(ancheNessuna: true)),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ElencoWebcam::route('/'),
            'create' => CreaWebcam::route('/nuova'),
            'edit' => ModificaWebcam::route('/{record}/modifica'),
        ];
    }
}
