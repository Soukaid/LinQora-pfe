<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\Inscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    /**
     * GET /api/events
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Event::with(['ateliers'])
            ->withCount('inscriptions as participants')
            ->when(! $user->isSuperAdmin(), fn($q) => $q->where('idEntreprise', $user->idEntreprise))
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
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json(['message' => 'Non authentifié'], 401);
            }

            $validated = $request->validate([
                'title'       => 'required|string|max:255',
                'description' => 'nullable|string',
                'dateDebut'   => 'required|date',
                'dateFin'     => 'nullable|date',
                'location'    => 'required|string',
                'capacity'    => 'required|integer|min:1',
                'type'        => 'required|in:Présentiel,Hybride,Virtuel',
                'mode'        => 'nullable|string',
                'visibility'  => 'required|in:public,private',
                'status'      => 'nullable|in:Brouillon,Programmé,Publié,Terminé,Annulé',
                'image'       => 'nullable|string',
                'paquettePdf' => 'nullable|string',
                'localisationGps' => 'nullable|string',
                'lienStreaming' => 'nullable|string',
                'materielRequis' => 'nullable|string',
                'badge_color'    => 'nullable|string',
                'badge_orientation' => 'nullable|string',
                'sessions'    => 'nullable|array',
            ]);

            $imagePath = null;
            if ($request->has('image') && $request->image) {
                $imagePath = $this->handleImage($request->image);
            }

            $idEntreprise = $user->idEntreprise;
            if (!$idEntreprise && $user->isSuperAdmin()) {
                $idEntreprise = \App\Models\Company::first()?->idEntreprise;
            }

            $event = Event::create([
                'title'       => $validated['title'],
                'description' => $validated['description'] ?? null,
                'dateDebut'   => $validated['dateDebut'],
                'dateFin'     => $validated['dateFin'] ?? null,
                'location'    => $validated['location'],
                'capacity'    => $validated['capacity'],
                'type'        => $validated['type'],
                'mode'        => $validated['mode'] ?? $validated['type'],
                'visibility'  => $validated['visibility'],
                'image'       => $imagePath,
                'paquettePdf' => $validated['paquettePdf'] ?? null,
                'localisationGps' => $validated['localisationGps'] ?? null,
                'lienStreaming' => $validated['lienStreaming'] ?? null,
                'materielRequis' => $validated['materielRequis'] ?? null,
                'badge_color' => $validated['badge_color'] ?? '#4361EE',
                'badge_orientation' => $validated['badge_orientation'] ?? 'portrait',
                'idEntreprise'  => $idEntreprise,
                'idUtilisateur'  => $user->idUtilisateur,
                'status'      => $validated['status'] ?? 'Brouillon',
            ]);

            if (isset($validated['sessions']) && count($validated['sessions']) > 0) {
                foreach ($validated['sessions'] as $session) {
                    $event->ateliers()->create([
                        'title'       => $session['title'],
                        'description' => $session['description'] ?? null,
                        'heureDebut'  => $session['heureDebut'] ?? null,
                        'heureFin'    => $session['heureFin'] ?? null,
                        'salle'       => $session['room'] ?? null,
                        'speaker'     => $session['speaker'] ?? null,
                        'categorie'   => $session['category'] ?? $session['categorie'] ?? null,
                    ]);
                }
            }

            $event->load('ateliers');
            $event->loadCount('inscriptions as participants');

            ActivityLog::record($user->idUtilisateur, $event->idEvenement, "a créé l'événement", $event->title);

            return response()->json($this->formatEvent($event), 201);
            
        } catch (\Exception $e) {
            Log::error('Erreur création événement: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la création de l\'événement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/events/{id}
     */
    public function show(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $event->load('ateliers', 'inscriptions.user');
        $event->loadCount('inscriptions as participants');

        return response()->json($this->formatEvent($event));
    }

    /**
     * PUT /api/events/{id}
     */
    public function update(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $validated = $request->validate([
            'title'              => 'sometimes|required|string|max:255',
            'description'        => 'nullable|string',
            'dateDebut'          => 'sometimes|required|date',
            'dateFin'            => 'nullable|date',
            'location'           => 'sometimes|required|string|max:255',
            'capacity'           => 'sometimes|required|integer|min:1',
            'type'               => 'sometimes|in:Présentiel,Hybride,Virtuel',
            'mode'               => 'nullable|string',
            'status'             => 'sometimes|in:Brouillon,Programmé,Publié,Terminé,Annulé',
            'visibility'         => 'sometimes|in:public,private',
            'image'              => 'nullable|string',
            'paquettePdf'        => 'nullable|string',
            'localisationGps'    => 'nullable|string',
            'lienStreaming'      => 'nullable|string',
            'materielRequis'     => 'nullable|string',
            'badge_color'        => 'nullable|string|max:10',
            'badge_orientation'  => 'nullable|in:portrait,landscape',
        ]);

        if ($request->has('image')) {
            $validated['image'] = $this->handleImage($request->image);
        }

        $event->update($validated);
        $event->loadCount('inscriptions as participants');

        return response()->json($this->formatEvent($event->load('ateliers')));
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

    /**
     * GET /api/dashboard/stats
     */
    public function dashboardStats(Request $request): JsonResponse
    {
        $user = $request->user();

        $eventsQuery = Event::when(! $user->isSuperAdmin(), fn($q) =>
            $q->where('idEntreprise', $user->idEntreprise)
        );

        $events        = $eventsQuery->withCount('inscriptions as participants')->get();
        $totalInscrits = $events->sum('participants');
        $totalCapacity = $events->sum('capacity');

        $registrationsByDay = Inscription::selectRaw(
                "DATE(created_at) as date, COUNT(*) as inscrits"
            )
            ->whereHas('event', fn($q) =>
                $q->when(! $user->isSuperAdmin(), fn($q2) =>
                    $q2->where('idEntreprise', $user->idEntreprise)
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

        $recentActivity = ActivityLog::with('user', 'event')
            ->when(! $user->isSuperAdmin(), fn($q) =>
                $q->whereHas('event', fn($q2) =>
                    $q2->where('idEntreprise', $user->idEntreprise)
                )
            )
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn($log) => [
                'user'   => $log->user?->nom ?? 'Système',
                'action' => $log->action,
                'target' => $log->target,
                'time'   => $log->created_at->diffForHumans(),
            ]);

        return response()->json([
            'totalInscrits'      => $totalInscrits,
            'totalCapacity'      => $totalCapacity,
            'eventsCount'        => $events->count(),
            'meetingsCount'      => \App\Models\MeetingRequest::count(),
            'registrationsByDay' => $registrationsByDay,
            'recentActivity'     => $recentActivity,
        ]);
    }

    private function formatEvent(Event $event): array
    {
        return [
            'id'          => (string) $event->idEvenement,
            'title'       => $event->title,
            'description' => $event->description,
            'dateDebut'   => $event->dateDebut?->toIso8601String(),
            'dateFin'     => $event->dateFin?->toIso8601String(),
            'location'    => $event->location,
            'participants' => (int) ($event->participants_count ?? $event->inscriptions_count ?? 0),
            'capacity'    => $event->capacity,
            'type'        => $event->type,
            'mode'        => $event->mode,
            'status'      => $event->status,
            'visibility'  => $event->visibility,
            'image'       => $event->image ? (str_starts_with($event->image, 'http') ? $event->image : Storage::url($event->image)) : null,
            'paquettePdf' => $event->paquettePdf,
            'localisationGps' => $event->localisationGps,
            'lienStreaming' => $event->lienStreaming,
            'materielRequis' => $event->materielRequis,
            'badge_color'        => $event->badge_color,
            'badge_orientation'  => $event->badge_orientation,
            'ateliers'    => $event->ateliers->map(fn($s) => [
                'id' => (string) $s->idAtelier,
                'title' => $s->title,
                'heureDebut' => $s->heureDebut,
                'heureFin' => $s->heureFin,
                'salle' => $s->salle,
                'categorie' => $s->categorie,
            ]),
            'created_at'  => $event->created_at?->toIso8601String(),
        ];
    }

    private function handleImage(?string $image): ?string
    {
        if (! $image) return null;

        if (str_starts_with($image, 'data:image/')) {
            [$mime, $data] = explode(',', $image, 2);
            $ext      = str_contains($mime, 'png') ? 'png' : 'jpg';
            $filename = 'events/' . uniqid() . '.' . $ext;
            Storage::disk('public')->put($filename, base64_decode($data));
            return $filename;
        }

        return $image;
    }

    private function authorizeEvent(\App\Models\User $user, Event $event): void
    {
        if (! $user->isSuperAdmin() && $event->idEntreprise !== $user->idEntreprise) {
            abort(403, 'Accès refusé.');
        }
    }
}
