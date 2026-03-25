<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->renameColumn('date', 'dateDebut');
            $table->dateTime('dateFin')->nullable();
            $table->string('mode')->nullable(); // Correspond à type mais on peut le garder en plus ou renommer
            $table->string('paquettePdf')->nullable();
            $table->string('localisationGps')->nullable();
            $table->string('lienStreaming')->nullable();
            $table->text('materielRequis')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->renameColumn('dateDebut', 'date');
            $table->dropColumn(['dateFin', 'mode', 'paquettePdf', 'localisationGps', 'lienStreaming', 'materielRequis']);
        });
    }
};
