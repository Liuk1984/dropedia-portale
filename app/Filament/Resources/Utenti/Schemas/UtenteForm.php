<?php

namespace App\Filament\Resources\Utenti\Schemas;

use App\Enums\Ruolo;
use App\Models\User;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UtenteForm
{
    public static function configure(Schema $schema): Schema
    {
        /** Un amministratore non può togliersi il ruolo o sospendersi da solo (resterebbe fuori dal pannello). */
        $sestesso = fn (?User $record): bool => $record !== null && $record->is(auth()->user());

        return $schema
            ->columns(2)
            ->components([
                Section::make('Utente')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Nome e cognome')->required()->maxLength(255),
                        TextInput::make('email')->label('Email')->email()->required()->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->rule(Password::min(12)->letters()->numbers())
                            ->required(fn ($livewire): bool => $livewire instanceof CreateRecord)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn ($livewire): string => $livewire instanceof CreateRecord
                                ? 'Almeno 12 caratteri con lettere e numeri. L\'utente potrà cambiarla dal suo profilo.'
                                : 'Lasciare vuoto per non cambiarla.'),
                        Toggle::make('attivo')->label('Attivo')->default(true)
                            ->helperText('Un utente sospeso non può entrare nel pannello.')
                            ->disabled($sestesso)->dehydrated(fn (?User $record): bool => ! $sestesso($record)),
                    ]),
                Section::make('Ruolo')
                    ->schema([
                        Radio::make('ruolo')
                            ->hiddenLabel()
                            ->required()
                            ->options(Ruolo::class)
                            ->descriptions(collect(Ruolo::cases())->mapWithKeys(fn (Ruolo $r) => [$r->value => $r->descrizione()])->all())
                            ->default(Ruolo::Consultazione->value)
                            ->disabled($sestesso)->dehydrated(fn (?User $record): bool => ! $sestesso($record)),
                    ]),
            ]);
    }
}
