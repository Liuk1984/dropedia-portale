<?php

namespace App\Filament\Resources\Stazioni\Tables;

use App\Dati\Esportazione;
use App\Dati\FileExcel;
use App\Dati\SorgenteDati;
use App\Models\Anagrafica\Stazione;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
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
                EditAction::make(),
                ActionGroup::make([
                    Action::make('esporta')
                        ->label('Esporta')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('gray')
                        ->modalHeading(fn (Stazione $record): string => 'Esporta i dati di '.$record->nomeLeggibile())
                        ->modalSubmitActionLabel('Scarica il file Excel')
                        ->schema([
                            Radio::make('tipo')->label('Cosa esportare')->required()->default(FileExcel::MISURE)->options([
                                FileExcel::MISURE => 'Tutte le misure (una riga ogni rilevazione)',
                                FileExcel::GIORNI => 'Riepilogo giornaliero (minimi, massimi, pioggia)',
                            ]),
                            DatePicker::make('da')->label('Dal')->required()->native(false)->displayFormat('d/m/Y')
                                ->default(fn () => now()->subDays(7)->toDateString())->maxDate(now()),
                            DatePicker::make('a')->label('Al')->required()->native(false)->displayFormat('d/m/Y')
                                ->default(fn () => now()->toDateString())->maxDate(now())->afterOrEqual('da')
                                ->rule(fn (Get $get) => function (string $attributo, mixed $valore, \Closure $errore) use ($get): void {
                                    $da = $get('da');
                                    if ($da && CarbonImmutable::parse($da)->diffInDays(CarbonImmutable::parse($valore)) >= Esportazione::GIORNI_MASSIMI) {
                                        $errore('Si può esportare al massimo un anno alla volta.');
                                    }
                                }),
                        ])
                        ->action(function (Stazione $record, array $data) {
                            $da = CarbonImmutable::parse($data['da']);
                            $a = CarbonImmutable::parse($data['a']);
                            $file = app(FileExcel::class)->crea($record->nomeLeggibile(), $record->Id, $record->IdTipoLink, $da, $a, $data['tipo']);

                            return response()->download($file, FileExcel::nomeFile($record->nomeLeggibile(), $da, $a, $data['tipo']))
                                ->deleteFileAfterSend();
                        }),
                    ViewAction::make()->hidden(fn (Stazione $record): bool => auth()->user()?->can('update', $record) ?? false),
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
                ])->label('Altro')->icon('heroicon-m-ellipsis-vertical')->color('gray'),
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
