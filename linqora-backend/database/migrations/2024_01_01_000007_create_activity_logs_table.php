<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            // action: "registered", "checked_in", "scanned", "created_event", etc.
            $table->string('action');
            // cible lisible: "Tech Summit", "Atelier IA", ...
            $table->string('target')->nullable();
            $table->json('meta')->nullable(); // données supplémentaires libres
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
