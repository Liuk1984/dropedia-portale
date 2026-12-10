<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\StazioneController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Pagina di una stazione: indirizzo nuovo e indirizzi del vecchio portale
Route::get('/stazione/{stazione}', [StazioneController::class, 'mostra'])
    ->whereNumber('stazione')
    ->name('stazione');

Route::get('/stazioni/{cartella}/{pagina?}', [StazioneController::class, 'perCartella'])
    ->where('cartella', '[A-Za-z0-9_-]+')
    ->where('pagina', 'index\.(php|html?)')
    ->name('stazione.cartella');

Route::get('/StationsData/StationDropedia.php', [StazioneController::class, 'vecchioUrl']);
