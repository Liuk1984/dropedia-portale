<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Chi ha modificato per ultimo una pagina dal pannello. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagine', function (Blueprint $table) {
            $table->foreignId('modificata_da')->nullable()->after('pubblicata')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pagine', function (Blueprint $table) {
            $table->dropConstrainedForeignId('modificata_da');
        });
    }
};
