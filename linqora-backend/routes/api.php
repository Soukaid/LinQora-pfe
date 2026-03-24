<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\EventSessionController;
use App\Http\Controllers\Api\NetworkingController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — LinQora
|--------------------------------------------------------------------------
|
| Toutes les routes retournent du JSON.
| Les routes publiques (auth + inscription événement) n'ont pas de middleware.
| Tout le reste est protégé par Sanctum (auth:sanctum).
|
*/

// ─── Auth (publiques) ────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('login',    [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
});

// ─── Page publique d'événement ────────────────────────────────────────────────
// GET  /api/events/{id}/public  → données réduites pour PublicEvent.jsx (sans auth)
Route::get('events/{event}/public', function (\App\Models\Event $event) {
    abort_if($event->visibility !== 'public' || $event->status !== 'Publié', 404);
    return response()->json([
        'id'          => (string) $event->id,
        'title'       => $event->title,
        'description' => $event->description,
        'date'        => $event->date?->toIso8601String(),
        'location'    => $event->location,
        'capacity'    => $event->capacity,
        'participants'=> $event->registrations()->count(),
        'type'        => $event->type,
        'image'       => $event->image,
        'sessions'    => $event->sessions->map(fn($s) => [
            'id'      => (string) $s->id,
            'title'   => $s->title,
            'time'    => $s->time,
            'room'    => $s->room,
            'speaker' => $s->speaker,
        ]),
    ]);
})->where('event', '[0-9]+');

// ─── Inscription publique ─────────────────────────────────────────────────────
// POST /api/events/{id}/register → RegistrationDialog.jsx (sans auth)
Route::post('events/{event}/register', [RegistrationController::class, 'store'])
     ->where('event', '[0-9]+');

// ─── Routes protégées ────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me',      [AuthController::class, 'me']);

    // Dashboard
    Route::get('dashboard/stats', [EventController::class, 'dashboardStats']);

    // Événements
    Route::apiResource('events', EventController::class);

    // Sessions (programme) d'un événement
    Route::prefix('events/{event}/sessions')->group(function () {
        Route::post('/',          [EventSessionController::class, 'store']);
        Route::put('/{session}',  [EventSessionController::class, 'update']);
        Route::delete('/{session}', [EventSessionController::class, 'destroy']);
    })->where(['event' => '[0-9]+', 'session' => '[0-9]+']);

    // Participants & Check-in
    Route::get('participants',                       [RegistrationController::class, 'index']);
    Route::post('participants/{registration}/checkin', [RegistrationController::class, 'checkIn']);
    Route::delete('participants/{registration}',     [RegistrationController::class, 'destroy']);

    // Scan QR
    Route::post('scan', [RegistrationController::class, 'scan']);

    // Mes tickets (MyTickets.jsx)
    Route::get('my-tickets', [RegistrationController::class, 'myTickets']);

    // Networking
    Route::prefix('networking')->group(function () {
        Route::get('participants',    [NetworkingController::class, 'participants']);
        Route::get('messages/{userId}', [NetworkingController::class, 'messages']);
        Route::post('messages',       [NetworkingController::class, 'sendMessage']);
        Route::get('meetings',        [NetworkingController::class, 'meetings']);
        Route::post('meetings',       [NetworkingController::class, 'requestMeeting']);
        Route::patch('meetings/{meeting}', [NetworkingController::class, 'updateMeeting']);
    });

    // Profil
    Route::get('profile',  [ProfileController::class, 'show']);
    Route::put('profile',  [ProfileController::class, 'update']);

    // Paramètres
    Route::prefix('settings')->group(function () {
        Route::get('/',              [SettingsController::class, 'index']);
        Route::put('organisation',   [SettingsController::class, 'updateOrganisation']);
        Route::post('api-key',       [SettingsController::class, 'generateApiKey']);
        Route::post('webhooks',      [SettingsController::class, 'storeWebhook']);
        Route::post('invite',        [SettingsController::class, 'inviteMember']);
        Route::put('plan',           [SettingsController::class, 'updatePlan']);
    });

    // Entreprises (SUPER_ADMIN + COMPANY_ADMIN)
    Route::apiResource('companies', CompanyController::class);

    // Historique
    Route::get('history', [ActivityLogController::class, 'index']);

    // Live Dashboard (LiveDashboard.jsx) — stats temps réel d'un événement
    Route::get('events/{event}/live', function (\App\Models\Event $event) {
        $event->loadCount([
            'registrations as total'   => fn($q) => $q,
            'registrations as presents' => fn($q) => $q->where('status', 'Présent'),
            'registrations as absents'  => fn($q) => $q->where('status', 'Absent'),
        ]);

        // Inscriptions par heure aujourd'hui
        $byHour = \App\Models\Registration::where('event_id', $event->id)
            ->whereDate('created_at', today())
            ->selectRaw("HOUR(created_at) as hour, COUNT(*) as count")
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->map(fn($r) => ['name' => "{$r->hour}:00", 'count' => $r->count]);

        // Répartition par type de ticket (PieChart)
        $byTicket = \App\Models\Registration::where('event_id', $event->id)
            ->selectRaw("ticket_type as name, COUNT(*) as value")
            ->groupBy('ticket_type')
            ->get()
            ->map(fn($r) => ['name' => $r->name, 'value' => $r->value]);

        return response()->json([
            'total'     => $event->total,
            'presents'  => $event->presents,
            'absents'   => $event->absents,
            'capacity'  => $event->capacity,
            'by_hour'   => $byHour,
            'by_ticket' => $byTicket,
        ]);
    })->where('event', '[0-9]+');
});
