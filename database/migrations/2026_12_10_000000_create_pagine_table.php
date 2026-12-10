<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pagine di contenuto del sito (prima nel WordPress): home, servizi, chi siamo.
 * Il contenuto è HTML: per ora lo scrive solo il seeder (testi controllati a mano);
 * quando ci sarà l'editor nel pannello (M4) andrà ripulito prima di salvarlo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagine', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('titolo');
            $table->text('contenuto');
            $table->boolean('nel_menu')->default(false);
            $table->unsignedSmallInteger('ordine_menu')->default(0);
            $table->boolean('pubblicata')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagine');
    }
};
