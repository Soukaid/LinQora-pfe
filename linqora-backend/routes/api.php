<?php

use App\Http\Controllers\Api\AtelierController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\NetworkingController;
use App\Http\Controllers\Api\ProfilController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Route de test (toujours utile)
Route::get('/test', function() {
    return response()->json([
        'success' => true,
        'message' => 'API Laravel fonctionne !',
        'timestamp' => now()->toDateTimeString()
    ]);
});

// Routes d'authentification publiques
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
});

// Page publique d'événement
Route::get('events/{event}/public', function (\App\Models\Event $event) {
    abort_if($event->visibility !== 'public' || $event->status !== 'Publié', 404);
    return response()->json([
        'idEvenement' => (string) $event->idEvenement,
        'title' => $event->title,
        'description' => $event->description,
        'dateDebut' => $event->dateDebut?->toIso8601String(),
        'location' => $event->location,
        'capacity' => $event->capacity,
        'participants' => $event->inscriptions()->count(),
        'type' => $event->type,
        'image' => $event->image ? (str_starts_with($event->image, 'http') ? $event->image : \Illuminate\Support\Facades\Storage::url($event->image)) : null,
        'ateliers' => $event->ateliers->map(fn($s) => [
            'id' => (string) $s->idAtelier,
            'title' => $s->title,
            'heureDebut' => $s->heureDebut,
            'heureFin' => $s->heureFin,
            'salle' => $s->salle,
            'categorie' => $s->categorie,
        ]),
    ]);
})->where('event', '[0-9]+');

// Inscription publique
Route::post('events/{event}/register', [RegistrationController::class, 'store'])
     ->where('event', '[0-9]+');

// Routes protégées (nécessitent authentification)
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    // Dashboard
    Route::get('dashboard/stats', [EventController::class, 'dashboardStats']);

    // Événements
    Route::apiResource('events', EventController::class);

    // Sessions (programme)
    Route::prefix('events/{event}/sessions')->group(function () {
        Route::post('/', [AtelierController::class, 'store']);
        Route::put('/{session}', [AtelierController::class, 'update']);
        Route::delete('/{session}', [AtelierController::class, 'destroy']);
    })->where(['event' => '[0-9]+', 'session' => '[0-9]+']);

    // Participants
    Route::get('participants', [RegistrationController::class, 'index']);
    Route::post('participants/{registration}/checkin', [RegistrationController::class, 'checkIn']);
    Route::delete('participants/{registration}', [RegistrationController::class, 'destroy']);

    // Scan QR
    Route::post('scan', [RegistrationController::class, 'scan']);

    // Mes tickets
    Route::get('my-tickets', [RegistrationController::class, 'myTickets']);

    // Networking
    Route::prefix('networking')->group(function () {
        Route::get('participants', [NetworkingController::class, 'participants']);
        Route::get('messages/{userId}', [NetworkingController::class, 'messages']);
        Route::post('messages', [NetworkingController::class, 'sendMessage']);
        Route::get('meetings', [NetworkingController::class, 'meetings']);
        Route::post('meetings', [NetworkingController::class, 'requestMeeting']);
        Route::patch('meetings/{meeting}', [NetworkingController::class, 'updateMeeting']);
    });

    // Profil
    Route::get('profile', [ProfilController::class, 'show']);
    Route::put('profile', [ProfilController::class, 'update']);

    // Paramètres
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'index']);
        Route::put('organisation', [SettingsController::class, 'updateOrganisation']);
        Route::post('api-key', [SettingsController::class, 'generateApiKey']);
        Route::post('webhooks', [SettingsController::class, 'storeWebhook']);
        Route::post('invite', [SettingsController::class, 'inviteMember']);
        Route::put('plan', [SettingsController::class, 'updatePlan']);
    });

    // Entreprises
    Route::apiResource('companies', CompanyController::class);

    // Historique
    Route::get('history', [ActivityLogController::class, 'index']);

    // Live Dashboard
    Route::get('events/{event}/live', function (\App\Models\Event $event) {
        $event->loadCount([
            'inscriptions as total' => fn($q) => $q,
            'inscriptions as presents' => fn($q) => $q->where('status', 'Présent'),
            'inscriptions as absents' => fn($q) => $q->where('status', 'Absent'),
        ]);

        $byHour = \App\Models\Inscription::where('idEvenement', $event->idEvenement)
            ->whereDate('created_at', today())
            ->selectRaw("HOUR(created_at) as hour, COUNT(*) as count")
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->map(fn($r) => ['name' => "{$r->hour}:00", 'count' => $r->count]);

        $byTicket = \App\Models\Inscription::where('idEvenement', $event->idEvenement)
            ->selectRaw("ticket_type as name, COUNT(*) as value")
            ->groupBy('ticket_type')
            ->get()
            ->map(fn($r) => ['name' => $r->name, 'value' => $r->value]);

        return response()->json([
            'total' => $event->total,
            'presents' => $event->presents,
            'absents' => $event->absents,
            'capacity' => $event->capacity,
            'by_hour' => $byHour,
            'by_ticket' => $byTicket,
        ]);
    })->where('event', '[0-9]+');
});
