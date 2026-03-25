<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Atelier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AtelierController extends Controller
{
    /**
     * POST /api/events/{event}/sessions
     */
    public function store(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $request->validate([
            'title'       => 'required|string|max:255',
            'heureDebut'  => 'required|string',
            'heureFin'    => 'required|string',
            'room'        => 'nullable|string|max:255',
            'categorie'   => 'nullable|string|max:255',
        ]);

        $atelier = $event->ateliers()->create([
            'title'      => $request->title,
            'heureDebut' => $request->heureDebut,
            'heureFin'   => $request->heureFin,
            'salle'      => $request->room,
            'categorie'  => $request->categorie,
        ]);

        return response()->json($this->formatAtelier($atelier), 201);
    }

    /**
     * PUT /api/events/{event}/sessions/{session}
     */
    public function update(Request $request, Event $event, Atelier $session): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);
        abort_if($session->idEvenement !== $event->idEvenement, 404);

        $request->validate([
            'title'       => 'sometimes|required|string|max:255',
            'heureDebut'  => 'sometimes|required|string',
            'heureFin'    => 'sometimes|required|string',
            'room'        => 'nullable|string|max:255',
            'categorie'   => 'nullable|string|max:255',
        ]);

        $session->update([
            'title'      => $request->title ?? $session->title,
            'heureDebut' => $request->heureDebut ?? $session->heureDebut,
            'heureFin'   => $request->heureFin ?? $session->heureFin,
            'salle'      => $request->room ?? $session->salle,
            'categorie'  => $request->categorie ?? $session->categorie,
        ]);

        return response()->json($this->formatAtelier($session));
    }

    /**
     * DELETE /api/events/{event}/sessions/{session}
     */
    public function destroy(Request $request, Event $event, Atelier $session): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);
        abort_if($session->idEvenement !== $event->idEvenement, 404);

        $session->delete();

        return response()->json(['message' => 'Session supprimée.']);
    }

    private function formatAtelier(Atelier $s): array
    {
        return [
            'id'         => (string) $s->idAtelier,
            'title'      => $s->title,
            'heureDebut' => $s->heureDebut,
            'heureFin'   => $s->heureFin,
            'salle'      => $s->salle,
            'categorie'  => $s->categorie,
        ];
    }

    private function authorizeEvent(\App\Models\User $user, Event $event): void
    {
        if (! $user->isSuperAdmin() && $event->idEntreprise !== $user->idEntreprise) {
            abort(403, 'Accès refusé.');
        }
    }
}
