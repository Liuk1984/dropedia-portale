<?php

namespace App\Filament\Resources\VociMenu;

use App\Filament\Resources\VociMenu\Pages\GestisciVociMenu;
use App\Filament\Support\EtichetteItaliane;
use App\Models\VoceMenu;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use UnitEnum;

/** Menu "Stazioni meteo" del sito: zone e voci, con l'ordine da trascinare. Permessi in AnagraficaPolicy. */
class VoceMenuResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = VoceMenu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = 'Sito';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'voce del menu stazioni';

    protected static ?string $pluralModelLabel = 'menu delle stazioni';

    protected static ?string $slug = 'menu-stazioni';

    protected static ?string $recordTitleAttribute = 'etichetta';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('zona')
                ->required()
                ->maxLength(60)
                ->datalist(fn (): array => VoceMenu::query()->distinct()->orderBy('zona')->pluck('zona')->all())
                ->helperText('Una zona esistente o una nuova: le zone compaiono nel menu nell\'ordine della loro prima voce.'),
            TextInput::make('etichetta')->label('Testo nel menu')->required()->maxLength(100),
            Select::make('cartella')
                ->label('Pagina della stazione')
                ->required()
                ->searchable()
                ->options(fn (): array => VoceMenu::cartelleDisponibili())
                ->rule(fn (): In => Rule::in(array_keys(VoceMenu::cartelleDisponibili())))
                ->unique(ignoreRecord: true),
            TextInput::make('ordine')->label('Posizione')->integer()->minValue(0)->maxValue(10000)
                ->default(fn (): int => (int) VoceMenu::query()->max('ordine') + 10),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordine')
            ->reorderable('ordine')
            ->defaultGroup(Group::make('zona')->label('Zona')->collapsible()
                // Zone nell'ordine del sito: secondo la loro prima voce, non in ordine alfabetico
                ->orderQueryUsing(fn ($query, string $direction) => $query->orderByRaw(
                    '(select min(v2.ordine) from voci_menu as v2 where v2.zona = voci_menu.zona) '.($direction === 'desc' ? 'desc' : 'asc'))))
            ->paginated(false)
            ->columns([
                TextColumn::make('etichetta')->label('Testo nel menu')->searchable(),
                TextColumn::make('cartella')->label('Pagina')
                    ->formatStateUsing(fn (string $state): string => VoceMenu::cartelleDisponibili()[$state] ?? $state.' (cartella non trovata)'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('La voce esce dal menu; la pagina della stazione resta raggiungibile.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => GestisciVociMenu::route('/'),
        ];
    }
}
