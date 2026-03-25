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
        // Update users table
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nom');
            $table->string('prenom')->nullable();
            $table->string('telephone')->nullable();
            $table->string('cin')->nullable();
            $table->date('dateNaissance')->nullable();
            $table->string('ville')->nullable();
            $table->text('adresse')->nullable();
            $table->string('photo')->nullable();
        });

        // Update companies table
        Schema::table('companies', function (Blueprint $table) {
            $table->string('logo')->nullable();
            $table->string('secteurActivite')->nullable();
            $table->string('pays')->nullable();
            $table->string('ville')->nullable();
            $table->string('siteWeb')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nom', 'name');
            $table->dropColumn(['prenom', 'telephone', 'cin', 'dateNaissance', 'ville', 'adresse', 'photo']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['logo', 'secteurActivite', 'pays', 'ville', 'siteWeb']);
        });
    }
};
