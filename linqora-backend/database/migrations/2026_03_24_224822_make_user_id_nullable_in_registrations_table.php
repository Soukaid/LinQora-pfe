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
        Schema::table('registrations', function (Blueprint $table) {
            // 1. Ajouter un index simple sur event_id pour que la FK puisse continuer à fonctionner
            $table->index('event_id');
            
            // 2. Supprimer l'ancienne contrainte unique
            $table->dropUnique(['event_id', 'user_id']);
            
            // 3. Rendre user_id nullable
            $table->unsignedBigInteger('user_id')->nullable()->change();
            
            // 4. Ajouter la nouvelle contrainte unique sur event_id + email
            $table->unique(['event_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'email']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->unique(['event_id', 'user_id']);
            $table->dropIndex(['event_id']);
        });
    }
};
