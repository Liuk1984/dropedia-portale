<?php

namespace App\Providers;

use App\Models\AllarmeInviato;
use App\Models\Anagrafica\GruppoWebcam;
use App\Models\Anagrafica\NumeroTelefono;
use App\Models\Anagrafica\Stazione;
use App\Models\Anagrafica\Webcam;
use App\Models\Pagina;
use App\Models\RegolaAllarme;
use App\Models\User;
use App\Models\VoceMenu;
use App\Policies\AnagraficaPolicy;
use App\Policies\PaginaPolicy;
use App\Policies\RegistroAllarmiPolicy;
use App\Policies\StazionePolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Stazione::class, StazionePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(NumeroTelefono::class, AnagraficaPolicy::class);
        Gate::policy(Webcam::class, AnagraficaPolicy::class);
        Gate::policy(GruppoWebcam::class, AnagraficaPolicy::class);
        Gate::policy(Pagina::class, PaginaPolicy::class);
        Gate::policy(VoceMenu::class, AnagraficaPolicy::class);
        Gate::policy(RegolaAllarme::class, AnagraficaPolicy::class);
        Gate::policy(AllarmeInviato::class, RegistroAllarmiPolicy::class);

        // Ultimo accesso degli utenti del pannello, per vedere account inutilizzati da togliere.
        Event::listen(Login::class, function (Login $evento): void {
            if ($evento->user instanceof User) {
                $evento->user->forceFill(['ultimo_accesso_at' => now()])->saveQuietly();
            }
        });
    }
}
