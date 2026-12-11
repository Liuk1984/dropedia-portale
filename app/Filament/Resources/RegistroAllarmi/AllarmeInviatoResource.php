<?php

namespace App\Filament\Resources\RegistroAllarmi;

use App\Filament\Resources\RegistroAllarmi\Pages\ElencoAllarmi;
use App\Filament\Support\EtichetteItaliane;
use App\Models\AllarmeInviato;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Registro degli allarmi mandati (o simulati in prova): solo lettura, per tutti gli utenti del pannello. */
class AllarmeInviatoResource extends Resource
{
    use EtichetteItaliane;

    protected static ?string $model = AllarmeInviato::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Allarmi';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'allarme';

    protected static ?string $pluralModelLabel = 'registro degli allarmi';

    protected static ?string $slug = 'registro-allarmi';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('regola.nome')->label('Regola'),
            TextEntry::make('tipo')->badge(),
            TextEntry::make('misurato_alle')->label('Misura delle')->dateTime('d/m/Y H:i'),
            TextEntry::make('inviato_alle')->label('Inviato alle')->dateTime('d/m/Y H:i'),
            TextEntry::make('valore'),
            TextEntry::make('prova')->formatStateUsing(fn (bool $state): string => $state ? 'Sì, nessun invio reale' : 'No'),
            TextEntry::make('testo')->columnSpanFull(),
            TextEntry::make('esito')->columnSpanFull()->placeholder('nessun destinatario'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('inviato_alle', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('regola'))
            ->columns([
                TextColumn::make('inviato_alle')->label('Quando')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('regola.nome')->label('Regola'),
                TextColumn::make('tipo')->badge()->color(fn (string $state): string => $state === AllarmeInviato::CONFERMA ? 'danger' : 'warning'),
                TextColumn::make('valore'),
                TextColumn::make('sms_destinatari')->label('SMS'),
                TextColumn::make('email_destinatari')->label('Email'),
                TextColumn::make('prova')->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Prova' : 'Inviato')
                    ->color(fn (bool $state): string => $state ? 'gray' : 'success'),
            ])
            ->filters([
                SelectFilter::make('regola_id')->label('Regola')->relationship('regola', 'nome'),
                TernaryFilter::make('prova')->label('Prova'),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ElencoAllarmi::route('/'),
        ];
    }
}
