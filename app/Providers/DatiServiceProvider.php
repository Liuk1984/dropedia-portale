<?php

namespace App\Providers;

use App\Allarmi\Controllo;
use App\Allarmi\Sms\InviaSms;
use App\Allarmi\Sms\SmsSimulato;
use App\Allarmi\Sms\SmsTools;
use App\Dati\Esportazione;
use App\Dati\Grafici;
use App\Dati\SorgenteDati;
use App\Monitoraggio\StazioniFerme;
use App\Stazioni\ImmaginiWebcam;
use App\Stazioni\Indirizzi;
use App\Stazioni\StazioniDismesse;
use App\View\MenuComposer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** Collega i servizi che leggono dropediarete alla loro connessione. */
class DatiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SorgenteDati::class, fn () => new SorgenteDati(DB::connection('dropediarete'), (bool) config('stazioni.calcolo_diretto', true)));
        $this->app->singleton(Grafici::class, fn () => new Grafici(
            DB::connection('dropediarete'),
            array_map('intval', (array) config('stazioni.giorni_grafici', [])),
        ));
        $this->app->bind(InviaSms::class, fn () => config('allarmi.sms.chiave') !== '' && config('allarmi.sms.segreto') !== ''
            ? new SmsTools((string) config('allarmi.sms.chiave'), (string) config('allarmi.sms.segreto'), (string) config('allarmi.sms.mittente'))
            : new SmsSimulato);
        $this->app->bind(Controllo::class, fn ($app) => new Controllo(
            $app->make(SorgenteDati::class),
            $app->make(InviaSms::class),
            (bool) config('allarmi.invio_reale'),
            (string) config('allarmi.sms.prefisso', '+39'),
        ));
        $this->app->bind(StazioniFerme::class, fn ($app) => new StazioniFerme($app->make(SorgenteDati::class), (int) config('monitoraggio.ore_stazione_ferma', 3)));
        $this->app->singleton(Esportazione::class, fn () => new Esportazione(DB::connection('dropediarete')));
        $this->app->singleton(ImmaginiWebcam::class, fn () => ImmaginiWebcam::predefinita());
        $this->app->singleton(Indirizzi::class, fn () => Indirizzi::daConfigurazione());
        $this->app->scoped(MenuComposer::class);
        $this->app->scoped(StazioniDismesse::class, fn () => new StazioniDismesse(DB::connection('dropediarete')));
    }

    public function boot(): void
    {
        // La home mostra le stazioni anche nella colonna laterale: stesso calcolo, una volta per richiesta
        View::composer(['layouts.dropedia', 'home'], MenuComposer::class);
    }
}
