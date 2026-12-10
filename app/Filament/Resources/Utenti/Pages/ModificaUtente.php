<?php

namespace App\Filament\Resources\Utenti\Pages;

use App\Filament\Resources\Utenti\UtenteResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class ModificaUtente extends EditRecord
{
    protected static string $resource = UtenteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('azzera2fa')
                ->label('Azzera verifica in due passaggi')
                ->icon('heroicon-o-device-phone-mobile')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Da usare se l\'utente ha perso il telefono e i codici di recupero: al prossimo accesso dovrà configurare di nuovo l\'app.')
                ->visible(fn (User $record): bool => $record->getAppAuthenticationSecret() !== null)
                ->action(function (User $record): void {
                    $record->saveAppAuthenticationSecret(null);
                    $record->saveAppAuthenticationRecoveryCodes(null);
                    Notification::make()->success()->title('Verifica in due passaggi azzerata')->send();
                }),
            DeleteAction::make(),
        ];
    }
}
