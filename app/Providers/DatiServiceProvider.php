<?php

namespace App\Providers;

use App\Dati\SorgenteDati;
use App\Stazioni\Indirizzi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

/** Collega i servizi che leggono dropediarete alla loro connessione. */
class DatiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SorgenteDati::class, fn () => new SorgenteDati(DB::connection('dropediarete')));
        $this->app->singleton(Indirizzi::class, fn () => Indirizzi::daConfigurazione());
    }
}
