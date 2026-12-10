<?php

use Illuminate\Support\Facades\Schedule;

// Controllo giornaliero dello spazio su disco (config/monitoraggio.php).
Schedule::command('dropedia:controlla-disco')
    ->dailyAt((string) config('monitoraggio.ora', '07:00'))
    ->withoutOverlapping();
