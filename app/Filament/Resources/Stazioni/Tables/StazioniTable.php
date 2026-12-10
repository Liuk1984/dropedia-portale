<?php

namespace App\Filament\Resources\Stazioni\Tables;

use App\Dati\SorgenteDati;
use App\Models\Anagrafica\Stazione;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StazioniTable
{
    /** Dopo quante ore senza dati una stazione è "ferma" (come nella home). */
    public const ORE_PRIMA_DI_FERMA = 2;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('Nome')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('comune'))
            ->columns([
                TextColumn::make('Id')->sortable(),
                TextColumn::make('Nome')
                    ->formatStateUsing(fn (Stazione $record): string => $record->nomeLeggibile())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('comune.nome')->label('Comune'),
                TextColumn::make('IdTipoLink')
                    ->label('Collegamento')
                    ->formatStateUsing(fn (int $state): string => Stazione::TIPI_COLLEGAMENTO[$state] ?? (string) $state)
                    ->sortable(),
                TextColumn::make('ultimo_dato')
                    ->label('Ultimo dato')
                    ->state(fn (Stazione $record): string => self::ultimoDato($record) ?? 'nessun dato')
                    ->color(fn (Stazione $record): string => self::ferma($record) ? 'danger' : 'success'),
                IconColumn::make('HasPage')->label('Pagina')->boolean()->falseColor('gray'),
                IconColumn::make('monitored')->label('Allarmi')->boolean()->falseColor('gray'),
                TextColumn::make('Dismessa')
                    ->label('Stato')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Dismessa' : 'In servizio')
                    ->color(fn (bool $state): string => $state ? 'gray' : 'success'),
            ])
            ->filters([
                TernaryFilter::make('Dismessa')
                    ->label('Stato')
                    ->placeholder('Tutte')
                    ->trueLabel('Solo dismesse')
                    ->falseLabel('Solo in servizio')
                    ->default(false),
                SelectFilter::make('IdTipoLink')->label('Collegamento')->options(Stazione::TIPI_COLLEGAMENTO),
                TernaryFilter::make('HasPage')->label('Pagina pubblica'),
            ])
            ->recordActions([
                ViewAction::make()->hidden(fn (Stazione $record): bool => auth()->user()?->can('update', $record) ?? false),
                EditAction::make(),
                Action::make('dismetti')
                    ->label(fn (Stazione $record): string => $record->Dismessa ? 'Rimetti in servizio' : 'Dismetti')
                    ->icon(fn (Stazione $record): string => $record->Dismessa ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-archive-box')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Stazione $record): string => $record->Dismessa
                        ? 'La stazione tornerà nella home e nel menu.'
                        : 'La stazione uscirà dalla home e dal menu. La sua pagina resta raggiungibile.')
                    ->authorize(fn (Stazione $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (Stazione $record): void {
                        $record->update(['Dismessa' => ! $record->Dismessa]);
                        Notification::make()->success()
                            ->title($record->Dismessa ? 'Stazione dismessa' : 'Stazione rimessa in servizio')->send();
                    }),
            ]);
    }

    /** @var \WeakMap<Stazione, CarbonImmutable|null>|null ultima ora letta per ogni riga mostrata */
    private static ?\WeakMap $ore = null;

    private static function ultimaOra(Stazione $stazione): ?CarbonImmutable
    {
        self::$ore ??= new \WeakMap;

        if (! self::$ore->offsetExists($stazione)) {
            self::$ore[$stazione] = app(SorgenteDati::class)->ultimaOsservazione($stazione->Id, $stazione->IdTipoLink)?->dataOra;
        }

        return self::$ore[$stazione];
    }

    public static function ultimoDato(Stazione $stazione): ?string
    {
        return self::ultimaOra($stazione)?->format('d/m/Y H:i');
    }

    public static function ferma(Stazione $stazione): bool
    {
        $ora = self::ultimaOra($stazione);

        return $ora === null || $ora->diffInHours(CarbonImmutable::now()) >= self::ORE_PRIMA_DI_FERMA;
    }
}
