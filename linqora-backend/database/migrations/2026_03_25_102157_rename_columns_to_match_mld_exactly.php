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
        // 1. Table Utilisateurs
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('id', 'idUtilisateur');
            $table->renameColumn('company_id', 'idEntreprise');
        });
        Schema::rename('users', 'utilisateurs');

        // 2. Table Entreprises
        Schema::table('companies', function (Blueprint $table) {
            $table->renameColumn('id', 'idEntreprise');
        });
        Schema::rename('companies', 'entreprises');

        // 3. Table Evenements
        Schema::table('events', function (Blueprint $table) {
            $table->renameColumn('id', 'idEvenement');
            $table->renameColumn('company_id', 'idEntreprise');
            $table->renameColumn('created_by', 'idUtilisateur');
        });
        Schema::rename('events', 'evenements');

        // 4. Table Inscriptions
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->renameColumn('id', 'idInscription');
            $table->renameColumn('event_id', 'idEvenement');
            $table->renameColumn('user_id', 'idUtilisateur');
            $table->renameColumn('participant_id', 'idParticipant');
        });

        // 5. Table Ateliers
        Schema::table('ateliers', function (Blueprint $table) {
            $table->renameColumn('id', 'idAtelier');
            $table->renameColumn('event_id', 'idEvenement');
        });

        // 6. Table Participants
        Schema::table('participants', function (Blueprint $table) {
            $table->renameColumn('id', 'idParticipant');
            $table->renameColumn('user_id', 'idUtilisateur');
        });

        // 7. Table Speakers
        Schema::table('speakers', function (Blueprint $table) {
            $table->renameColumn('id', 'idSpeaker');
            $table->renameColumn('user_id', 'idUtilisateur');
        });

        // 8. Table Atelier-Speaker
        Schema::table('atelier_speaker', function (Blueprint $table) {
            $table->renameColumn('atelier_id', 'idAtelier');
            $table->renameColumn('speaker_id', 'idSpeaker');
        });

        // 9. Table PointageEv
        Schema::table('pointage_ev', function (Blueprint $table) {
            $table->renameColumn('id', 'idPointageEv');
            $table->renameColumn('inscription_id', 'idInscription');
        });

        // 10. Table PointageAtelier
        Schema::table('pointage_atelier', function (Blueprint $table) {
            $table->renameColumn('id', 'idPointageAT');
            $table->renameColumn('inscription_id', 'idInscription');
            $table->renameColumn('atelier_id', 'idAtelier');
        });

        // 11. Table Feedbacks
        Schema::table('feedbacks', function (Blueprint $table) {
            $table->renameColumn('id', 'idFeedback');
            $table->renameColumn('inscription_id', 'idInscription');
        });

        // 12. Table ProfilNetworking
        Schema::table('profil_networking', function (Blueprint $table) {
            $table->renameColumn('id', 'idProfil');
            $table->renameColumn('participant_id', 'idParticipant');
        });

        // 13. Table Rencontres
        Schema::table('rencontres', function (Blueprint $table) {
            $table->renameColumn('id', 'idRencontre');
            $table->renameColumn('profil_id', 'idProfil');
            $table->renameColumn('profil_target_id', 'idProfil_1');
        });

        // 14. Table Notifications
        Schema::table('notifications_mld', function (Blueprint $table) {
            $table->renameColumn('id', 'idNotification');
            $table->renameColumn('user_id', 'idUtilisateur');
            $table->renameColumn('rencontre_id', 'idRencontre');
            $table->renameColumn('event_id', 'idEvenement');
        });
        Schema::rename('notifications_mld', 'notifications');

        // 15. Table Roles
        Schema::table('roles_mld', function (Blueprint $table) {
            $table->renameColumn('id', 'idRole');
        });
        Schema::rename('roles_mld', 'roles');

        // 16. Table utilisateur_role
        Schema::table('utilisateur_role', function (Blueprint $table) {
            $table->renameColumn('user_id', 'idUtilisateur');
            $table->renameColumn('role_id', 'idRole');
        });

        // 17. Table activity_logs
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->renameColumn('user_id', 'idUtilisateur');
            $table->renameColumn('event_id', 'idEvenement');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Skip down for now as it's complex and we are aiming for a fresh state
    }
};
