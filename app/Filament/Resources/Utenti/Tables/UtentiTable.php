<?php

namespace App\Filament\Resources\Utenti\Tables;

use App\Enums\Ruolo;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UtentiTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('ruolo')->badge()->sortable(),
                IconColumn::make('attivo')->boolean(),
                IconColumn::make('due_passaggi')
                    ->label('Due passaggi')
                    ->state(fn (User $record): bool => $record->getAppAuthenticationSecret() !== null)
                    ->boolean(),
                TextColumn::make('ultimo_accesso_at')->label('Ultimo accesso')->dateTime('d/m/Y H:i')->placeholder('mai')->sortable(),
            ])
            ->filters([
                SelectFilter::make('ruolo')->options(Ruolo::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
