<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventSessionController extends Controller
{
    /**
     * POST /api/events/{event}/sessions
     *
     * Correspond à addSession dans le slice Redux.
     */
    public function store(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $request->validate([
            'title'   => 'required|string|max:255',
            'time'    => 'required|string|max:50',
            'room'    => 'nullable|string|max:255',
            'speaker' => 'nullable|string|max:255',
        ]);

        $session = $event->sessions()->create($request->only('title', 'time', 'room', 'speaker'));

        return response()->json($this->formatSession($session), 201);
    }

    /**
     * PUT /api/events/{event}/sessions/{session}
     *
     * Correspond à updateSession dans le slice Redux.
     */
    public function update(Request $request, Event $event, EventSession $session): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);
        abort_if($session->event_id !== $event->id, 404);

        $request->validate([
            'title'   => 'sometimes|required|string|max:255',
            'time'    => 'sometimes|required|string|max:50',
            'room'    => 'nullable|string|max:255',
            'speaker' => 'nullable|string|max:255',
        ]);

        $session->update($request->only('title', 'time', 'room', 'speaker'));

        return response()->json($this->formatSession($session));
    }

    /**
     * DELETE /api/events/{event}/sessions/{session}
     *
     * Correspond à deleteSession dans le slice Redux.
     */
    public function destroy(Request $request, Event $event, EventSession $session): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);
        abort_if($session->event_id !== $event->id, 404);

        $session->delete();

        return response()->json(['message' => 'Session supprimée.']);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function formatSession(EventSession $s): array
    {
        return [
            'id'      => (string) $s->id,
            'title'   => $s->title,
            'time'    => $s->time,
            'room'    => $s->room,
            'speaker' => $s->speaker,
        ];
    }

    private function authorizeEvent(\App\Models\User $user, Event $event): void
    {
        if (! $user->isSuperAdmin() && $event->company_id !== $user->company_id) {
            abort(403, 'Accès refusé.');
        }
    }
}
