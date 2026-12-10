<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaginaController;
use App\Http\Controllers\StazioneController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Pagine di una stazione: indirizzo nuovo e indirizzi del vecchio portale, con le stesse sottopagine
Route::get('/stazione/{stazione}/{pagina?}', [StazioneController::class, 'mostra'])
    ->whereNumber('stazione')
    ->where('pagina', StazioneController::ESPRESSIONE_PAGINE)
    ->name('stazione');

Route::get('/stazioni/{cartella}/{pagina?}', [StazioneController::class, 'perCartella'])
    ->where('cartella', '[A-Za-z0-9_-]+')
    ->where('pagina', StazioneController::ESPRESSIONE_PAGINE)
    ->name('stazione.cartella');

Route::get('/StationsData/{pagina}', [StazioneController::class, 'vecchioUrl'])
    ->where('pagina', 'StationDropedia\.php|RiepilogoMensileDropedia\.php|RiepilogoAnnualeDropedia\.php|GraficiStazioneDropedia\.php|webcams\.php|mappa\.php');

// Pagine di contenuto con gli indirizzi del vecchio WordPress (permalink /%postname%.htm)
Route::get('/{slug}.htm', [PaginaController::class, 'mostra'])
    ->where('slug', '[a-z0-9-]+')
    ->name('pagina');
