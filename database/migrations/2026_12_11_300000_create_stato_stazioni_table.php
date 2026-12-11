<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stato "in trasmissione / ferma" di ogni stazione, per avvisare solo quando cambia (DB portale). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stato_stazioni', function (Blueprint $table) {
            $table->unsignedInteger('id_stazione')->primary();
            $table->dateTime('ultimo_dato')->nullable();
            $table->boolean('ferma')->default(false);
            $table->dateTime('ferma_dal')->nullable();
            $table->dateTime('controllata_alle');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stato_stazioni');
    }
};
