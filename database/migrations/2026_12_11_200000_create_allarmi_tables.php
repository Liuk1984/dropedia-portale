<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Motore degli allarmi (M5): regole per cliente e registro degli invii, nel DB portale. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regole_allarme', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->unsignedInteger('id_stazione');
            $table->string('grandezza', 30);
            $table->string('confronto', 2)->default('>');
            $table->decimal('soglia', 8, 2);
            $table->string('messaggio', 300);
            $table->boolean('sms')->default(true);
            $table->boolean('email')->default(true);
            $table->text('destinatari_email')->nullable();
            $table->unsignedSmallInteger('conferma_entro_minuti')->nullable();
            $table->unsignedSmallInteger('pausa_ore')->default(12);
            $table->unsignedSmallInteger('misura_valida_minuti')->default(60);
            $table->boolean('attiva')->default(true);
            $table->timestamps();
        });

        Schema::create('allarmi_inviati', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regola_id')->constrained('regole_allarme')->cascadeOnDelete();
            $table->unsignedInteger('id_stazione');
            $table->decimal('valore', 8, 2);
            $table->dateTime('misurato_alle');
            $table->dateTime('inviato_alle');
            $table->string('tipo', 10);
            $table->string('testo', 400);
            $table->unsignedSmallInteger('sms_destinatari')->default(0);
            $table->unsignedSmallInteger('email_destinatari')->default(0);
            $table->boolean('prova')->default(false);
            $table->text('esito')->nullable();
            $table->timestamps();
            $table->index(['regola_id', 'inviato_alle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allarmi_inviati');
        Schema::dropIfExists('regole_allarme');
    }
};
