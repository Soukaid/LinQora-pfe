<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    /**
     * GET /api/events
     *
     * Retourne la liste paginée avec les filtres du composant Events.jsx :
     *   ?search=    ?status[]=Publié  ?type[]=Présentiel
     *
     * Chaque item correspond exactement à l'objet event utilisé dans le slice Redux.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Event::with(['sessions'])
            ->withCount('registrations as participants') // -> participants_count alias "participants"
            ->when(! $user->isSuperAdmin(), fn($q) => $q->where('company_id', $user->company_id))
            ->when($request->search, fn($q, $s) =>
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('location', 'like', "%{$s}%")
            )
            ->when($request->status, fn($q, $statuses) =>
                $q->whereIn('status', (array) $statuses)
            )
            ->when($request->type, fn($q, $types) =>
                $q->whereIn('type', (array) $types)
            )
            ->latest();

        $events = $query->paginate(20);

        return response()->json([
            'data' => $events->map(fn($e) => $this->formatEvent($e)),
            'meta' => [
                'total'        => $events->total(),
                'current_page' => $events->currentPage(),
                'last_page'    => $events->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/events
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'date'        => 'required|date',
            'location'    => 'required|string|max:255',
            'capacity'    => 'required|integer|min:1',
            'type'        => 'required|in:Présentiel,Hybride,Virtuel',
            'status'      => 'required|in:Brouillon,Programmé,Publié',
            'visibility'  => 'required|in:public,private',
            'image'       => 'nullable|string',
            'sessions'    => 'nullable|array',
            'sessions.*.title'   => 'required|string',
            'sessions.*.time'    => 'required|string',
            'sessions.*.room'    => 'nullable|string',
            'sessions.*.speaker' => 'nullable|string',
        ]);

        $user  = $request->user();
        $image = $this->handleImage($request->image);

        $event = Event::create([
            'company_id'  => $user->company_id,
            'created_by'  => $user->id,
            'title'       => $request->title,
            'description' => $request->description,
            'date'        => $request->date,
            'location'    => $request->location,
            'capacity'    => $request->capacity,
            'type'        => $request->type,
            'status'      => $request->status,
            'visibility'  => $request->visibility,
            'image'       => $image,
        ]);

        // Sessions associées
        if ($request->has('sessions')) {
            foreach ($request->sessions as $sessionData) {
                $event->sessions()->create($sessionData);
            }
        }

        ActivityLog::record($user->id, $event->id, 'created_event', $event->title);

        return response()->json($this->formatEvent($event->load('sessions')), 201);
    }

    /**
     * GET /api/events/{id}
     */
    public function show(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $event->load('sessions', 'registrations.user');
        $event->loadCount('registrations as participants');

        return response()->json($this->formatEvent($event));
    }

    /**
     * PUT /api/events/{id}
     */
    public function update(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $request->validate([
            'title'              => 'sometimes|required|string|max:255',
            'description'        => 'nullable|string',
            'date'               => 'sometimes|required|date',
            'location'           => 'sometimes|required|string|max:255',
            'capacity'           => 'sometimes|required|integer|min:1',
            'type'               => 'sometimes|in:Présentiel,Hybride,Virtuel',
            'status'             => 'sometimes|in:Brouillon,Programmé,Publié,Terminé,Annulé',
            'visibility'         => 'sometimes|in:public,private',
            'image'              => 'nullable|string',
            'badge_color'        => 'nullable|string|max:10',
            'badge_orientation'  => 'nullable|in:portrait,landscape',
        ]);

        $data = $request->only([
            'title', 'description', 'date', 'location',
            'capacity', 'type', 'status', 'visibility',
            'badge_color', 'badge_orientation',
        ]);

        if ($request->has('image')) {
            $data['image'] = $this->handleImage($request->image);
        }

        $event->update($data);
        $event->loadCount('registrations as participants');

        return response()->json($this->formatEvent($event->load('sessions')));
    }

    /**
     * DELETE /api/events/{id}
     */
    public function destroy(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);
        $event->delete();

        return response()->json(['message' => 'Événement supprimé.']);
    }

    // ─── Stats Dashboard ─────────────────────────────────────────────────────

    /**
     * GET /api/dashboard/stats
     *
     * KPIs attendus par Dashboard.jsx :
     *   totalInscrits, totalCapacity, eventsCount, meetingsCount
     *   + registrationsByDay (graphe Recharts)
     */
    public function dashboardStats(Request $request): JsonResponse
    {
        $user = $request->user();

        $eventsQuery = Event::when(! $user->isSuperAdmin(), fn($q) =>
            $q->where('company_id', $user->company_id)
        );

        $events        = $eventsQuery->withCount('registrations as participants')->get();
        $totalInscrits = $events->sum('participants');
        $totalCapacity = $events->sum('capacity');

        // Inscriptions par jour sur les 7 derniers jours
        $registrationsByDay = \App\Models\Registration::selectRaw(
                "DATE(created_at) as date, COUNT(*) as inscrits"
            )
            ->whereHas('event', fn($q) =>
                $q->when(! $user->isSuperAdmin(), fn($q2) =>
                    $q2->where('company_id', $user->company_id)
                )
            )
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn($r) => [
                'name'     => \Carbon\Carbon::parse($r->date)
                                ->locale('fr')->isoFormat('ddd'),
                'inscrits' => $r->inscrits,
            ]);

        // Activités récentes (feed "Activités" dans Dashboard)
        $recentActivity = \App\Models\ActivityLog::with('user', 'event')
            ->when(! $user->isSuperAdmin(), fn($q) =>
                $q->whereHas('event', fn($q2) =>
                    $q2->where('company_id', $user->company_id)
                )
            )
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn($log) => [
                'user'   => $log->user?->name ?? 'Système',
                'action' => $log->action,
                'target' => $log->target,
                'time'   => $log->created_at->diffForHumans(),
            ]);

        return response()->json([
            'totalInscrits'      => $totalInscrits,
            'totalCapacity'      => $totalCapacity,
            'eventsCount'        => $events->count(),
            'meetingsCount'      => \App\Models\MeetingRequest::count(), // stat globale
            'registrationsByDay' => $registrationsByDay,
            'recentActivity'     => $recentActivity,
        ]);
    }

    // ─── Helpers privés ─────────────────────────────────────────────────────

    /**
     * Formate un Event en payload JSON exactement attendu par le slice Redux / composants.
     */
    private function formatEvent(Event $event): array
    {
        return [
            'id'          => (string) $event->id,
            'title'       => $event->title,
            'description' => $event->description,
            'date'        => $event->date?->toIso8601String(),
            'location'    => $event->location,
            'participants' => $event->participants ?? $event->registrations_count ?? 0,
            'capacity'    => $event->capacity,
            'status'      => $event->status,
            'image'       => $event->image,
            'type'        => $event->type,
            'visibility'  => $event->visibility,
            'badge_color'        => $event->badge_color,
            'badge_orientation'  => $event->badge_orientation,
            'sessions'    => $event->sessions->map(fn($s) => [
                'id'      => (string) $s->id,
                'title'   => $s->title,
                'time'    => $s->time,
                'room'    => $s->room,
                'speaker' => $s->speaker,
            ])->values()->all(),
        ];
    }

    /**
     * Gère une image envoyée en base64 ou en URL :
     * - Base64 → stocké dans storage/app/public/events/
     * - URL externe → conservée telle quelle
     */
    private function handleImage(?string $image): ?string
    {
        if (! $image) return null;

        if (str_starts_with($image, 'data:image/')) {
            [$mime, $data] = explode(',', $image, 2);
            $ext      = str_contains($mime, 'png') ? 'png' : 'jpg';
            $filename = 'events/' . uniqid() . '.' . $ext;
            Storage::disk('public')->put($filename, base64_decode($data));
            return Storage::disk('public')->url($filename);
        }

        return $image; // URL normale
    }

    private function authorizeEvent(\App\Models\User $user, Event $event): void
    {
        if (! $user->isSuperAdmin() && $event->company_id !== $user->company_id) {
            abort(403, 'Accès refusé.');
        }
    }
}
