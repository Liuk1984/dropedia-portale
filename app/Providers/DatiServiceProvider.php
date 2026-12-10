<?php

namespace App\Providers;

use App\Dati\Grafici;
use App\Dati\SorgenteDati;
use App\Stazioni\ImmaginiWebcam;
use App\Stazioni\Indirizzi;
use App\View\MenuComposer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** Collega i servizi che leggono dropediarete alla loro connessione. */
class DatiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SorgenteDati::class, fn () => new SorgenteDati(DB::connection('dropediarete')));
        $this->app->singleton(Grafici::class, fn () => new Grafici(
            DB::connection('dropediarete'),
            array_map('intval', (array) config('stazioni.giorni_grafici', [])),
        ));
        $this->app->singleton(ImmaginiWebcam::class, fn () => ImmaginiWebcam::predefinita());
        $this->app->singleton(Indirizzi::class, fn () => Indirizzi::daConfigurazione());
    }

    public function boot(): void
    {
        View::composer('layouts.dropedia', MenuComposer::class);
    }
}
