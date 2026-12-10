<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Utenti del pannello: ruolo, utente attivo o sospeso, verifica in due passaggi con app (Filament). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ruolo', 30)->default('consultazione')->after('password');
            $table->boolean('attivo')->default(true)->after('ruolo');
            $table->text('app_authentication_secret')->nullable()->after('attivo');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
            $table->timestamp('ultimo_accesso_at')->nullable()->after('app_authentication_recovery_codes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ruolo', 'attivo', 'app_authentication_secret', 'app_authentication_recovery_codes', 'ultimo_accesso_at']);
        });
    }
};
