<?php

namespace App\Filament\Resources\Pagine;

use App\Filament\Resources\Pagine\Pages\CreaPagina;
use App\Filament\Resources\Pagine\Pages\ElencoPagine;
use App\Filament\Resources\Pagine\Pages\ModificaPagina;
use App\Filament\Support\EtichetteItaliane;
use App\Models\Pagina;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;
use UnitEnum;

/** Pagine di contenuto del sito (home, servizi, chi siamo…). Permessi in App\Policies\PaginaPolicy. */
class PaginaResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = Pagina::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Sito';

    protected static ?string $modelLabel = 'pagina';

    protected static ?string $pluralModelLabel = 'pagine';

    protected static ?string $slug = 'pagine';

    protected static ?string $recordTitleAttribute = 'titolo';

    public static function form(Schema $schema): Schema
    {
        $home = fn (?Pagina $record): bool => $record?->slug === 'home';

        return $schema->columns(3)->components([
            Section::make('Testo')->columnSpan(2)->schema([
                TextInput::make('titolo')->required()->maxLength(255),
                RichEditor::make('contenuto')
                    ->required()
                    ->fileAttachments(false)
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'link'],
                        ['h2', 'h3'],
                        ['bulletList', 'orderedList', 'blockquote'],
                        ['undo', 'redo'],
                    ])
                    ->helperText('Al salvataggio il testo viene ripulito: script, riquadri esterni e stili nascosti vengono tolti.'),
            ]),
            Section::make('Pubblicazione')->columnSpan(1)->schema([
                TextInput::make('slug')
                    ->label('Indirizzo')
                    ->prefix(url('/').'/')
                    ->suffix('.htm')
                    ->required()
                    ->maxLength(100)
                    ->alphaDash()
                    ->unique(ignoreRecord: true)
                    ->rule(Rule::notIn(Pagina::SLUG_RISERVATI))
                    ->disabled($home)
                    ->helperText('Cambiarlo rompe i link già pubblicati altrove.'),
                Toggle::make('pubblicata')->default(true)->disabled($home),
                Toggle::make('nel_menu')->label('Nel menu in alto'),
                TextInput::make('ordine_menu')->label('Posizione nel menu')->integer()->minValue(0)->maxValue(100)->default(10),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordine_menu')
            ->modifyQueryUsing(fn ($query) => $query->with('autore'))
            ->columns([
                TextColumn::make('titolo')->searchable()->sortable(),
                TextColumn::make('slug')->label('Indirizzo')->formatStateUsing(fn (Pagina $record): string => $record->slug === 'home' ? '/' : '/'.$record->slug.'.htm'),
                IconColumn::make('pubblicata')->boolean()->falseColor('gray'),
                IconColumn::make('nel_menu')->label('Nel menu')->boolean()->falseColor('gray'),
                TextColumn::make('updated_at')->label('Ultima modifica')->dateTime('d/m/Y H:i')
                    ->description(fn (Pagina $record): string => $record->autore->name ?? ''),
            ])
            ->recordActions([
                Action::make('apri')->label('Apri')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Pagina $record): string => $record->url(), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ElencoPagine::route('/'),
            'create' => CreaPagina::route('/nuova'),
            'edit' => ModificaPagina::route('/{record}/modifica'),
        ];
    }
}
