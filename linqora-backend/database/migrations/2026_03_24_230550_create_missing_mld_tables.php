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
        // 1. Participant
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->string('organisation')->nullable();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 2. Rename registrations to inscriptions and update fields
        Schema::rename('registrations', 'inscriptions');
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dateTime('dateInscr')->nullable();
            $table->boolean('aPaye')->default(false);
            $table->boolean('presentGlobal')->default(false);
            $table->dateTime('dateConfirmation')->nullable();
            $table->renameColumn('qr_code', 'codeQr');
            $table->foreignId('participant_id')->nullable()->constrained('participants')->cascadeOnDelete();
        });

        // 3. Rename event_sessions to ateliers and update fields
        Schema::rename('event_sessions', 'ateliers');
        Schema::table('ateliers', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->string('categorie')->nullable();
            $table->time('heureDebut')->nullable();
            $table->time('heureFin')->nullable();
            $table->string('salle')->nullable();
            $table->integer('capacite')->nullable();
        });

        // 4. Speakers
        Schema::create('speakers', function (Blueprint $table) {
            $table->id();
            $table->string('nomComplet');
            $table->text('bio')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 5. Atelier-Speaker Pivot
        Schema::create('atelier_speaker', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atelier_id')->constrained('ateliers')->cascadeOnDelete();
            $table->foreignId('speaker_id')->constrained('speakers')->cascadeOnDelete();
            $table->timestamps();
        });

        // 6. PointageEv
        Schema::create('pointage_ev', function (Blueprint $table) {
            $table->id();
            $table->dateTime('heureEntree')->nullable();
            $table->boolean('estPresent')->default(false);
            $table->foreignId('inscription_id')->constrained('inscriptions')->cascadeOnDelete();
            $table->timestamps();
        });

        // 7. PointageAtelier
        Schema::create('pointage_atelier', function (Blueprint $table) {
            $table->id();
            $table->dateTime('heureScan')->nullable();
            $table->foreignId('inscription_id')->constrained('inscriptions')->cascadeOnDelete();
            $table->foreignId('atelier_id')->constrained('ateliers')->cascadeOnDelete();
            $table->timestamps();
        });

        // 8. Feedbacks
        Schema::create('feedbacks', function (Blueprint $table) {
            $table->id();
            $table->integer('note');
            $table->text('commentaire')->nullable();
            $table->dateTime('dateFeedback')->nullable();
            $table->foreignId('inscription_id')->constrained('inscriptions')->cascadeOnDelete();
            $table->timestamps();
        });

        // 9. ProfilNetworking
        Schema::create('profil_networking', function (Blueprint $table) {
            $table->id();
            $table->string('poste')->nullable();
            $table->string('linkedin')->nullable();
            $table->text('objectifs')->nullable();
            $table->string('photo')->nullable();
            $table->text('centreInteret')->nullable();
            $table->string('languesParlee')->nullable();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->timestamps();
        });

        // 10. Rencontres
        Schema::create('rencontres', function (Blueprint $table) {
            $table->id();
            $table->string('creaneau')->nullable();
            $table->string('statut')->nullable();
            $table->foreignId('profil_id')->constrained('profil_networking')->cascadeOnDelete();
            $table->foreignId('profil_target_id')->constrained('profil_networking')->cascadeOnDelete();
            $table->timestamps();
        });

        // 11. Notifications
        Schema::create('notifications_mld', function (Blueprint $table) {
            $table->id();
            $table->string('sujet');
            $table->text('contenu');
            $table->string('statutEnvoi')->nullable();
            $table->string('typeNotification')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('rencontre_id')->nullable()->constrained('rencontres')->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->timestamps();
        });

        // 12. Roles
        Schema::create('roles_mld', function (Blueprint $table) {
            $table->id();
            $table->string('nomRole');
            $table->timestamps();
        });

        // 13. utilisateur_role pivot
        Schema::create('utilisateur_role', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles_mld')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('utilisateur_role');
        Schema::dropIfExists('roles_mld');
        Schema::dropIfExists('notifications_mld');
        Schema::dropIfExists('rencontres');
        Schema::dropIfExists('profil_networking');
        Schema::dropIfExists('feedbacks');
        Schema::dropIfExists('pointage_atelier');
        Schema::dropIfExists('pointage_ev');
        Schema::dropIfExists('atelier_speaker');
        Schema::dropIfExists('speakers');
        
        Schema::table('ateliers', function (Blueprint $table) {
            $table->dropColumn(['categorie', 'heureDebut', 'heureFin', 'salle', 'capacite']);
        });
        Schema::rename('ateliers', 'event_sessions');
        
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropColumn(['dateInscr', 'aPaye', 'presentGlobal', 'dateConfirmation', 'participant_id']);
            $table->renameColumn('codeQr', 'qr_code');
        });
        Schema::rename('inscriptions', 'registrations');
        
        Schema::dropIfExists('participants');
    }
};
