<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('date');
            $table->string('location');
            $table->unsignedInteger('capacity')->default(500);
            $table->enum('type', ['Présentiel', 'Hybride', 'Virtuel'])->default('Présentiel');
            $table->enum('status', ['Brouillon', 'Programmé', 'Publié', 'Terminé', 'Annulé'])->default('Brouillon');
            $table->enum('visibility', ['public', 'private'])->default('public');
            $table->string('image')->nullable();
            // Badge settings
            $table->string('badge_color', 10)->default('#4361EE');
            $table->enum('badge_orientation', ['portrait', 'landscape'])->default('portrait');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
