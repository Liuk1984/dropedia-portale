<?php

namespace App\Filament\Resources\RegoleAllarme;

use App\Allarmi\Grandezza;
use App\Filament\Resources\RegoleAllarme\Pages\CreaRegola;
use App\Filament\Resources\RegoleAllarme\Pages\ElencoRegole;
use App\Filament\Resources\RegoleAllarme\Pages\ModificaRegola;
use App\Filament\Support\EtichetteItaliane;
use App\Filament\Support\SceltaStazione;
use App\Models\RegolaAllarme;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Regole di allarme dei clienti (soglie, destinatari, ripetizioni). Permessi in AnagraficaPolicy. */
class RegolaAllarmeResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = RegolaAllarme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Allarmi';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'regola di allarme';

    protected static ?string $pluralModelLabel = 'regole di allarme';

    protected static ?string $slug = 'regole-allarme';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Quando scatta')->columns(2)->columnSpanFull()->schema([
                TextInput::make('nome')->required()->maxLength(150)->helperText('Per esempio "Vento Seregno": compare nell\'oggetto delle email.'),
                SceltaStazione::make('id_stazione'),
                Select::make('grandezza')->required()->options(Grandezza::class)->default(Grandezza::Raffica->value),
                Select::make('confronto')->required()->options(['>' => 'sopra la soglia', '<' => 'sotto la soglia'])->default('>'),
                TextInput::make('soglia')->required()->numeric(),
                Toggle::make('attiva')->default(true)->inline(false),
            ]),
            Section::make('Cosa si manda')->columns(2)->columnSpanFull()->schema([
                TextInput::make('messaggio')->required()->maxLength(300)->columnSpanFull()
                    ->default('ALLERTA {stazione}: valore {valore} {unita} oltre la soglia di {soglia} {unita} alle {ora}')
                    ->helperText('Segnaposto: {stazione}, {valore}, {soglia}, {unita}, {ora}. Gli SMS oltre 160 caratteri costano doppio.'),
                Toggle::make('sms')->label('SMS ai numeri della stazione')->default(true)
                    ->helperText('I numeri si gestiscono in Rete → Numeri per gli allarmi.'),
                Toggle::make('email')->label('Email')->default(true),
                Textarea::make('destinatari_email')->label('Indirizzi email')->rows(5)->columnSpanFull()
                    ->helperText('Uno per riga.')
                    ->rule(fn () => function (string $attributo, mixed $valore, \Closure $errore): void {
                        foreach (preg_split('/[\s,;]+/', (string) $valore) ?: [] as $e) {
                            if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) === false) {
                                $errore("Indirizzo non valido: {$e}");

                                return;
                            }
                        }
                    }),
            ]),
            Section::make('Ripetizioni')->columns(3)->columnSpanFull()->schema([
                TextInput::make('conferma_entro_minuti')->label('Conferma entro (minuti)')->integer()->minValue(1)->maxValue(1440)->default(60)
                    ->helperText('Se entro questo tempo arriva un\'altra misura oltre soglia parte una conferma. Vuoto: nessuna conferma.'),
                TextInput::make('pausa_ore')->label('Pausa dopo l\'allarme (ore)')->required()->integer()->minValue(1)->maxValue(168)->default(12),
                TextInput::make('misura_valida_minuti')->label('Misura valida per (minuti)')->required()->integer()->minValue(5)->maxValue(1440)->default(60)
                    ->helperText('Una misura più vecchia non fa scattare l\'allarme (stazione ferma).'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->modifyQueryUsing(fn ($query) => $query->with('stazione'))
            ->columns([
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('id_stazione')->label('Stazione')
                    ->formatStateUsing(fn (RegolaAllarme $record): string => SceltaStazione::nome($record->stazione, $record->id_stazione)),
                TextColumn::make('condizione')->label('Condizione')
                    ->state(fn (RegolaAllarme $record): string => $record->grandezza->getLabel().' '.$record->confronto.' '.$record->soglia),
                IconColumn::make('sms')->label('SMS')->boolean()->falseColor('gray'),
                IconColumn::make('email')->boolean()->falseColor('gray'),
                IconColumn::make('attiva')->boolean()->falseColor('gray'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('La regola e il suo registro degli invii vengono cancellati.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ElencoRegole::route('/'),
            'create' => CreaRegola::route('/nuova'),
            'edit' => ModificaRegola::route('/{record}/modifica'),
        ];
    }
}
