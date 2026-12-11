<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Voci del menu "Stazioni meteo", modificabili dal pannello (prima in config('stazioni.menu')).
 * La migrazione copia le voci di partenza dalla configurazione.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voci_menu', function (Blueprint $table) {
            $table->id();
            $table->string('zona', 60);
            $table->string('etichetta', 100);
            $table->string('cartella', 100)->unique();
            $table->unsignedSmallInteger('ordine')->default(0);
            $table->timestamps();
        });

        $ordine = 0;
        foreach ((array) config('stazioni.menu', []) as $zona => $voci) {
            foreach ((array) $voci as $cartella => $etichetta) {
                $ordine += 10;
                DB::table('voci_menu')->insert(['zona' => $zona, 'etichetta' => $etichetta, 'cartella' => $cartella,
                    'ordine' => $ordine, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('voci_menu');
    }
};
