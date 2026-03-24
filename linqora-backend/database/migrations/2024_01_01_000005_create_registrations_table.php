<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table pivot enrichie : inscription d'un participant à un événement
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('organisation')->nullable();
            $table->string('job_title')->nullable();
            $table->enum('role', ['Participant', 'Speaker', 'VIP'])->default('Participant');
            $table->enum('ticket_type', ['Standard', 'Premium', 'VIP'])->default('Standard');
            $table->enum('status', ['En attente', 'Présent', 'Absent'])->default('En attente');
            $table->string('qr_code')->nullable()->unique(); // hash unique pour le badge/scan
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
