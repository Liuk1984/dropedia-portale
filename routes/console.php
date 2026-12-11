<?php

use Illuminate\Support\Facades\Schedule;

// Controllo giornaliero dello spazio su disco (config/monitoraggio.php).
Schedule::command('dropedia:controlla-disco')
    ->dailyAt((string) config('monitoraggio.ora', '07:00'))
    ->withoutOverlapping();

// Allarmi dei clienti (config/allarmi.php): in prova finché DROPEDIA_ALLARMI_INVIO_REALE=false.
Schedule::command('dropedia:controlla-allarmi')
    ->cron('*/'.max(1, (int) config('allarmi.ogni_minuti', 3)).' * * * *')
    ->withoutOverlapping(10);

// Stazioni che smettono di trasmettere o ripartono (config/monitoraggio.php): avviso solo ai cambiamenti.
Schedule::command('dropedia:controlla-stazioni-ferme')->hourlyAt(10)->withoutOverlapping(30);
